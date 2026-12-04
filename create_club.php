
<?php
session_start();

require_once('Models/ClubDataSet.php');
require_once('Models/UserDataSet.php');

$currentUserId = 1;
if (isset($_SESSION['user_id'])) {
    $currentUserId = (int)$_SESSION['user_id'];
}
if (isset($_GET['as'])) {
    $currentUserId = (int)$_GET['as'];
}

$clubDataSet = new ClubDataSet();
$userDataSet = new UserDataSet();

$user = $userDataSet->fetchUser($currentUserId);
if ($user === null) {
    http_response_code(404);
    exit('User not found');
}

$view = new stdClass();
$view->pageTitle = 'Start a club - ClubHub';
$view->activePage = 'discover';
$view->user = $user;

//the same tags as the Discover filters (also used to check what comes back)
$view->availableTags = [
    'Sport and fitness', 'Games', 'Reading', 'Creative', 'Outdoors', 'Social', 'Beginners welcome'
];
$maxTags = 3;
$maxDescription = 300;

$view->errors = [];
$view->form = ['name' => '', 'description' => '', 'tags' => []];


//create button
if (isset($_POST['createClub'])) {

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    //only keep tags that are in our list
    $tags = array_values(array_intersect(
        $view->availableTags, (array) ($_POST['tags'] ?? [])));

    if ($name === '') {
        $view->errors[] = 'Please enter a club name.';
    } elseif (mb_strlen($name) > 100) {
        $view->errors[] = 'Club name is too long.';
    }

    if ($description === '') {
        $view->errors[] = 'Please enter a club description.';
    }elseif (mb_strlen($description) > $maxDescription) {
        $view->errors[] = 'Club description must be ' . $maxDescription . ' characters or fewer.';
    }

    if (count($tags) < 1) {
        $view->errors[] = 'Please enter at least one tag.';
    } elseif (count($tags) > $maxTags) {
        $view->errors[] = 'Please choose up to ' . $maxTags . ' tags.';
    }

    if (empty($view->errors)) {
        //stored as 'Games, Social' - the format Discover's tag filter expects
        $newClubId = $clubDataSet->createClub($name, $description, implode(',', $tags), $currentUserId);

        if ($newClubId === false) {
            $view->errors[] = 'A club called "' . $name . '" already exists.';
        } else {
            header('Location: view_club.php?id=' . $newClubId); //go to the new club
            exit;
        }
    }

    $view->form = ['name' => $name, 'description' => $description, 'tags' => $tags];
}

require_once('Views/create_club.phtml');