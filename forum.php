<?php

// Controller for the club forum page.
// Gets the information needed from the database and passes it to the view.

session_start();

require_once('current_user.php');
require_once('Models/ForumDataSet.php');
require_once('Models/ClubDataSet.php');
require_once('Models/UserDataSet.php');

/*
 * saves the pictures chosen on the "Create a discussion" form for one post
 * same checks as photo_action.php: real picture type, size limit, random file name
 * returns [how many were saved, how many were rejected]
 */
function saveForumImages($forumDataSet, $clubId, $postId, $userId) {

    // the rules for pictures on a post
    $maxFiles = 4;                          // most pictures per post
    $maxBytes = 2 * 1024 * 1024;            // 2 MB each
    $allowedTypes = [                       // real picture type => file ending we save it with
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    $added = 0;
    $skipped = 0;

    // no picture field sent at all
    if (empty($_FILES['images']['name'])) {
        return [0, 0];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);   // looks inside a file to see what it really is
    $howMany = count($_FILES['images']['name']);

    for ($i = 0; $i < $howMany; $i++) {

        $error   = $_FILES['images']['error'][$i];     // 0 means the upload worked
        $tmpName = $_FILES['images']['tmp_name'][$i];  // where PHP put the file for now
        $size    = $_FILES['images']['size'][$i];      // size in bytes

        // nothing was chosen: not an error, just skip it quietly
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        // too many pictures: ignore the extras
        if ($i >= $maxFiles) {
            $skipped++;
            continue;
        }

        // the upload failed, it's empty, or it's too big
        if ($error !== UPLOAD_ERR_OK || $size === 0 || $size > $maxBytes) {
            $skipped++;
            continue;
        }

        // it must really be an uploaded file, and really a picture (the name can lie, the contents can't)
        $type = is_uploaded_file($tmpName) ? $finfo->file($tmpName) : '';
        if (!isset($allowedTypes[$type]) || getimagesize($tmpName) === false) {
            $skipped++;
            continue;
        }

        // saved in the gallery folder with a random name,
        // so nobody can overwrite another picture or sneak in a .php file
        $filePath = 'images/gallery/club' . $clubId . '_post' . $postId . '_' . bin2hex(random_bytes(6)) . '.' . $allowedTypes[$type];

        // move it into the folder, then record it in club_photos
        if (move_uploaded_file($tmpName, $filePath)) {
            $forumDataSet->addPostImage($clubId, $postId, $filePath, $userId);
            $added++;
        } else {
            $skipped++;
        }
    }

    return [$added, $skipped];
}

// Gets the club ID from the URL to identify which forum to display.
$clubId = (int)($_GET['id'] ?? 0);

// Creates the objects needed to access the database.
$clubDataSet = new ClubDataSet();
$userDataSet = new UserDataSet();
$forumDataSet = new ForumDataSet();

// Retrieves the selected club and checks the user's membership.
$club = $clubDataSet->fetchClub($clubId, $currentUserId);

// Stops the page from loading if the club does not exist.
if ($club === null) {
    http_response_code(404);
    exit('Club not found');
}

// Retrieves the user details needed for the shared header.
$user = $userDataSet->fetchUser($currentUserId);

// Checks that the user exists before continuing.
if ($user === null || $user === false) {
    exit('User not found');
}

// Creates a random security token and stores it in the session.
// This can be used to check that form submissions are valid.
if (!isset($_SESSION['forum_token'])) {
    $_SESSION['forum_token'] = bin2hex(random_bytes(32));
}

$isMember = $club->isMember();
$isLeader = ($club->getLeaderId() == $currentUserId);

// -------------------- handling the form --------------------//
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // if the pictures were bigger than the server allows, PHP empties the whole form
    // (even the security token), so tell the user why instead of "Something went wrong"
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $_SESSION['forum_error'] = 'Those pictures are too big. Each one must be under 2 MB.';
        header('Location: forum.php?id=' . $clubId);
        exit;
    }
    $action = $_POST["action"] ?? '';
    $jumpTo = ''; // which post to scroll to after reloading

    // security token must match the one in the sessions
    if (!hash_equals($_SESSION['forum_token'], $_POST['csrf_token'] ?? '')) {
        $_SESSION['forum_error'] = 'Something went wrong. Please try again.';
        // only member and leaders can post, reply or remove
    } elseif (!$isMember && !$isLeader) {
        $_SESSION['forum_error'] = 'Join the club to take part in the forum';


        // ---- send post ----
    } elseif ($action === 'create_post') {
        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');
        $category = trim($_POST['category'] ?? '');

        // check everything before saving (the database would reject it anyway)
        if ($title === '' || $body === '') {
            $_SESSION['forum_error'] = 'Please give your post a title and some text.';
        } elseif (mb_strlen($title) > 150 || mb_strlen($body) > 5000) {
            $_SESSION['forum_error'] = 'Your post is too long.';
        } elseif (!in_array($category, ForumDataSet::CATEGORIES, true)) {
            $_SESSION['forum_error'] = 'Please choose a category.';
        }  else {
            // save the post first, because the pictures need its id
            $newPostId = $forumDataSet->createPost($clubId, $currentUserId, $category, $title, $body);

            // then save any pictures that were chosen
            [$imagesAdded, $imagesSkipped] = saveForumImages($forumDataSet, $clubId, $newPostId, $currentUserId);

            // tell the user if some pictures were rejected
            if ($imagesSkipped > 0) {
                $_SESSION['forum_success'] = 'Your post has been published, but ' . $imagesSkipped
                    . ' picture(s) were skipped (up to 4 JPG, PNG or WEBP pictures under 2 MB).';
            } else {
                $_SESSION['forum_success'] = 'Your post has been published.';
            }
            $jumpTo = '#post-' . $newPostId;
        }

        // ---- Post reply ----
    } elseif ($action === 'create_reply') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        $post = $forumDataSet->fetchPost($postId);

        // the post must exist AND belong to this club
        if ($post === null || (int)$post['club_id'] !== $clubId) {
            $_SESSION['forum_error'] = 'That discussion no longer exists.';
        } elseif ($body === '') {
            $_SESSION['forum_error'] = 'Your reply is empty.';
        } elseif (mb_strlen($body) > 2000) {
            $_SESSION['forum_error'] = 'Your reply is too long.';
        } else {
            $forumDataSet->createReply($postId, $currentUserId, $body);
            $_SESSION['forum_success'] = 'Your reply has been posted.';
            $jumpTo = '#post-' . $postId;
        }

        // ---- Remove post (leader only) ----
    } elseif ($action === 'delete_post') {
        $postId = (int)($_POST['post_id'] ?? 0);
        $post = $forumDataSet->fetchPost($postId);

        // the post must exist and belong to this club
        if ($post === null || (int)$post['club_id'] !== $clubId) {
            $_SESSION['forum_error'] = 'That discussion no longer exists.';

            // only the leader, or the person who wrote the post, can remove it
            // (fetchPost gives us user_id, the post's author)
        } elseif (!$isLeader && (int)$post['user_id'] !== (int)$currentUserId) {
            $_SESSION['forum_error'] = 'You can only remove your own posts.';
        } else {
            $forumDataSet->deletePost($postId);
            $_SESSION['forum_success'] = 'The post has been removed.';
        }
    }

// reload the page (so refreshing doesn't send the form again),
// keeping the same club and jumping to the post if there is one
    header('Location: forum.php?id=' . $clubId . $jumpTo);
    exit;
}


// ------------------------ prepares the page ---------------------//

// Creates a view object to store the information needed by the PHTML.
$view = new stdClass();

$view->pageTitle = 'Club forum';
$view->activePage = 'discover';

// Passes the user and club information to the view.
$view->user = $user;
$view->club = $club;

// Checks if the current user has joined the selected club.
$view->isMember = $club->isMember();

// Compares the current user's ID with the club leader's ID.
// This is used to display the moderation options to the leader.
$view->isLeader = ($club->getLeaderId() == $currentUserId);
// The logged-in user's ID, so the view can show "Remove" on the user's own posts.
$view->currentUserId = (int)$currentUserId;

// Retrieves the search text from the URL.
// Uses an empty string if nothing has been entered.
$view->search = trim($_GET['search'] ?? '');

// Gets the selected filter or displays all posts by default.
$view->filter = $_GET['filter'] ?? 'all';

// Makes sure only the available filter options can be selected.
if (!in_array($view->filter, ['all', 'mine', 'advice'])) {
    $view->filter = 'all';
}

// Stores the discussions that will be displayed in the forum.
$view->posts = $forumDataSet->fetchPosts($clubId, $currentUserId, $view->filter, $view->search);

// Counts the discussions to display in the welcome banner.
$view->postCount = $forumDataSet->countPosts($clubId);

// Stores messages to inform the user about successful or failed actions.
$view->successMessage = $_SESSION['forum_success'] ?? '';
$view->errorMessage = $_SESSION['forum_error'] ?? '';
unset($_SESSION['forum_success'], $_SESSION['forum_error']);

// Passes the security token to the forms in the view.
$view->csrfToken = $_SESSION['forum_token'];

// Loads the forum page once all the information has been prepared.
require_once('Views/forum.phtml');