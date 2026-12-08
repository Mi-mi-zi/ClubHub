<?php
/*
 * Controller for edit profile page
 * It runs in two situations:
 * 1. user opens the page (a GET request) - shows the form with their saved details
 * 2. user presses 'save changes' (a POST) - checks the form, saves it then reloads the page
 */

session_start();
require_once('current_user.php');
require_once('Models/UserDataSet.php');
require_once('Models/InterestDataSet.php');

$view = new stdClass();
$view->pageTitle = 'Edit Profile';
$view->activePage = 'profile';



$userDataSet = new UserDataSet();

//loads the user from the database - null if they don't exist
$user = $userDataSet->fetchUser($currentUserId);
if ($user === null) {
    header('Location: index.php');
    exit;
}

$view->user = $user;

//interest checkboxes come from the database, so an interest added by user is shown to everyone
$interestDataSet = new InterestDataSet();
$view->availableInterests = $interestDataSet->fetchAllNames();

$view->availableTags = ['Easy-going', 'Creative', 'Competitive', 'Coffee lover', 'Adventurous',
    'Introvert', 'Extrovert', 'Team player', 'Early bird', 'Night owl',
    'Animal lover', 'Outdoorsy', 'Foodie', 'Always learning', 'Good listener',
    'Happy to meet new people'];
$maxTags = 5;

//values the form starts with
$view->form = [
    'name' => $user->getName(),
    'location' => $user->getLocation(),
    'interests' => $user->getInterests(),
    'personal_tags' => $user->getVibeTags()
];
$view->department = $user->getDepartment();
$view->picture = $user->getProfilePicture();
//disappearing messages dropdown: saved value => what the user sees
$view->disappearingOptions = ['Off' => 'Off', '24h' => '24 hours', '7d' => '7 days'];
$view->disappearing = $user->getDisappearing();
$view->errors = [];
$view->saved = isset($_GET['saved']);

//save button
if (isset($_POST['saveProfile'])) {

    //?? '' means 'use an empty string if the field wasn't sent'
    $name = trim($_POST['name']) ?? '';
    $location = trim($_POST['location']) ?? '';

    //interests: the ticked boxes, plus anything typed into the 'add you own interest' box
    $submittedInterests = (array) ($_POST['interests'] ?? []);
    if (trim($_POST['new_interest'] ?? '') !== '') {
        $submittedInterests[] = trim($_POST['new_interest']);
    }

    $known = array_map('mb_strtolower', $view->availableInterests); //lower case so 'games' matches 'Games'
    $interests = [];  //interests that already exist in the database
    $pendingInterests = []; //brand new ones - only saved if the whole form is valid
    foreach ($submittedInterests as $raw) {
        $interest = preg_replace('/\s+/u', ' ', trim((string) $raw)); //collapse extra spaces
        if ($interest === '') {
            continue;
        }
        $index = array_search(mb_strtolower($interest), $known, true);
        if ($index !== false) {
            $interests[] = $view->availableInterests[$index];
        } elseif (!preg_match('/^[\p{L}\p{N} \'&-]{2,30}$/u', $interest)) {
            //no commas: interests are stored as comma separated text
            $view->errors[] = "New interests must be 2-30 characters: letters, numbers, spaces, - ' or &.";
        } else {
            $pendingInterests[mb_strtolower($interest)] = $interest;  //keyed by lower case so 'Chess' and chess count once
        }
    }

    if (count($pendingInterests) > 3) {
        $view->errors[] = "You can create up to 3 new interests.";
    }
    $interests = array_values(array_unique(array_merge($interests, array_values($pendingInterests))));

    $tags = array_values(array_intersect($view->availableTags, (array) ($_POST['personal_tags'] ?? [])));

    //only accept one of our options, so nothing else can be saved
    $disappearing = 'off';
    if (isset($_POST['disappearing']) && isset($view->disappearingOptions[$_POST['disappearing']])) {
        $disappearing = $_POST['disappearing'];
    }

    if ($name === '') {
        $view->errors[] = 'Please enter your name.';
    } elseif (mb_strlen($name) > 100) {
        $view->errors[] = 'Your name is too long.';
    }

    if (mb_strlen($location) > 100) {
        $view->errors[] = 'Your location is too long.';
    }
    if (count($tags) > $maxTags) {
        $view->errors[] = 'Please choose up to ' . $maxTags . ' tags.';
    }

    $picturePath = null;
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['profile_picture'];
        $allowed = ['images/jpeg' => 'jpg', 'images/png' => 'png'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $view->errors[] = 'The picture could not be uploaded.';
        }elseif ($file['size'] > 2 * 1024 * 1024) {
            $view->errors[] = 'The picture is too large.';
        }else {
            //check the real file type,
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $view->errors[] = 'The picture must be a JPG or PNG.';
            }else {
                $picturePath = 'uploads/profiles/user_' . $currentUserId . '.' . $allowed[$mime];
            }
        }

    }

    if (empty($view->errors)) {
        //create the new interests in the shared table (findOrCreate gives back the stored spelling)
        $interests = array_values(array_unique(array_map(
            function ($interest) use ($interestDataSet, $currentUserId, $pendingInterests) {
                return isset($pendingInterests[mb_strtolower($interest)])
                    ? $interestDataSet->findOrCreate($interest, $currentUserId) : $interest;}, $interests)));

        $userDataSet->updateProfile($currentUserId, $name, $location, $interests, $tags, $picturePath);
        $userDataSet->updateDisappearing($currentUserId, $disappearing);
        header('Location: edit_profile.php?saved=1');
        exit;
    }

    //something was wrong: show the new (not yet showed) interests as ticked boxes so nothing typed is lost
    foreach ($pendingInterests as $newInterest) {
        $view->availableInterests[] = $newInterest;
    }

    //something was wrong: show what they typed, not saved values
    $view->form = [
        'name' => $name,
        'location' => $location,
        'interests' => $interests,
        'personal_tags' => $tags,
    ];

    $view->disappearing = $disappearing;
}

require_once('Views/edit_profile.phtml');