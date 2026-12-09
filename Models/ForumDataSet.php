<?php

// gives database connection
require_once('Models/DataSet.php');

/*
 * all database queries for the club forum
 * creates, reads and removes discussions and replies
 */
class ForumDataSet extends DataSet
{
    // categories for the post
    const CATEGORIES =['General discussion', 'Advice & tips', 'Questions', 'Club ideas'];

    // ------------ reading posts -----------------

    /**
     * club discussions, newest first
     * each post comes with its replies and its pictures
     */
    public function fetchPosts($clubId, $userId, $filter, $search) {

        // every post has its author's name and department
        $sql = "SELECT p.id, p.user_id, p.category, p.title, p.body, p.created_at, u.name, u.department
        FROM forum_posts p JOIN users u ON u.id = p.user_id WHERE p.club_id = :clubId";

        // add filter to WHERE
        if ($filter === 'mine') {
            $sql .= " AND p.user_id = :userId";
        } elseif ($filter === 'advice') {
            $sql .= " AND p.category = 'Advice & tips'";
        }

        // search
        if ($search !== '') {
            $sql .= " AND (p.title LIKE :search OR p.body LIKE :search)";
        }

        $sql .= " ORDER BY p.created_at DESC, p.id DESC";

        $statement = $this->_dbHandle->prepare($sql);
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        if ($filter === 'mine') {
            $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        }
        if ($search !== '') {
            $statement->bindValue(':search', '%' . $search . '%');
        }
        $statement->execute();
        $posts = $statement->fetchAll(PDO::FETCH_ASSOC);

        // give every post an empty replies list and an empty pictures list
        foreach ($posts as &$post) {
            $post['replies'] = [];
            $post['images'] = [];   // NEW
        }
        unset($post);

        if (count($posts) > 0) {
            $postIds = array_column($posts, 'id');
            $placeholders = implode(',', array_fill(0, count($postIds), '?'));

            $statement = $this->_dbHandle->prepare("SELECT r.post_id, r.body, r.created_at, u.name
            FROM forum_replies r JOIN users u ON u.id = r.user_id WHERE r.post_id IN ($placeholders) 
            ORDER BY r.created_at, r.id"); // oldest reply first
            $statement->execute($postIds);

            // put each reply under the post it belongs to
            $indexById = array_flip($postIds);
            while ($reply = $statement->fetch(PDO::FETCH_ASSOC)) {
                $posts[$indexById[$reply['post_id']]]['replies'][] = $reply;
            }

            // get the pictures for all these posts in one go (same idea as the replies)
            $statement = $this->_dbHandle->prepare("SELECT post_id, file_path
            FROM club_photos WHERE post_id IN ($placeholders) ORDER BY id");
            $statement->execute($postIds);

            // put each picture's path under the post it belongs to
            while ($image = $statement->fetch(PDO::FETCH_ASSOC)) {
                $posts[$indexById[$image['post_id']]]['images'][] = $image['file_path'];
            }
        }
        return $posts;
    }

    // total posts/dsicussions
    public function countPosts($clubId) {
        $statement = $this->_dbHandle->prepare("SELECT COUNT(*) FROM forum_posts WHERE club_id = :clubId");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    public function fetchPost($postId) {
        $statement = $this->_dbHandle->prepare("SELECT id, club_id, user_id FROM forum_posts WHERE id = :postId");
        $statement->bindValue(':postId', $postId, PDO::PARAM_INT);
        $statement->execute();
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    // ----------------- creating a post ----------------------------

    // create and send post
    public function createPost($clubId, $userId, $category, $title, $body)
    {
        $statement = $this->_dbHandle->prepare("INSERT INTO forum_posts(club_id,user_id,category,title,body, created_at)
        VALUES (:clubId, :userId, :category, :title, :body, :now)");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':category', $category);
        $statement->bindValue(':title', $title);
        $statement->bindValue(':body', $body);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
        return (int)$this->_dbHandle->lastInsertId();
    }

    // send a reply
    public function createReply($postId, $userId, $body) {
        $statement = $this->_dbHandle->prepare("INSERT INTO forum_replies(post_id, user_id, body, created_at)
        VALUES (:postId, :userId, :body, :now)");
        $statement->bindValue(':postId', $postId, PDO::PARAM_INT);
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':body', $body);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->execute();
    }

    // saves one forum picture into the club's photos table, linked to its post
    // (so it also shows in the Club Gallery)
    public function addPostImage($clubId, $postId, $filePath, $userId) {
        $statement = $this->_dbHandle->prepare("INSERT INTO club_photos (club_id, file_path, caption, uploaded_by, uploaded_at, post_id)
        VALUES (:clubId, :filePath, '', :userId, :now, :postId)");
        $statement->bindValue(':clubId', $clubId, PDO::PARAM_INT);
        $statement->bindValue(':filePath', $filePath);
        $statement->bindValue(':userId', $userId, PDO::PARAM_INT);
        $statement->bindValue(':now', gmdate('Y-m-d H:i:s'));
        $statement->bindValue(':postId', $postId, PDO::PARAM_INT);
        $statement->execute();
    }

    // ------------- removing posts ------------- //

    // only leaders can remove posts
    // removes the post, its replies, and its pictures (rows and files)
    public function deletePost($postId) {

        // remember where the picture files are before their rows are deleted
        $statement = $this->_dbHandle->prepare("SELECT file_path FROM club_photos WHERE post_id = :postId");
        $statement->bindValue(':postId', $postId, PDO::PARAM_INT);
        $statement->execute();
        $files = $statement->fetchAll(PDO::FETCH_COLUMN);

        // all the database deletes happen together, or none do
        $this->_dbHandle->beginTransaction();

        $statement = $this->_dbHandle->prepare("DELETE FROM forum_replies WHERE post_id = :postId");
        $statement->bindValue(':postId', $postId, PDO::PARAM_INT);
        $statement->execute();

        // the post's pictures go from the gallery too
        $statement = $this->_dbHandle->prepare("DELETE FROM club_photos WHERE post_id = :postId");
        $statement->bindValue(':postId', $postId, PDO::PARAM_INT);
        $statement->execute();

        $statement = $this->_dbHandle->prepare("DELETE FROM forum_posts WHERE id = :postId");
        $statement->bindValue(':postId', $postId, PDO::PARAM_INT);
        $statement->execute();

        $this->_dbHandle->commit();

        // now the database is done, delete the picture files from the folder
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}