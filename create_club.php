
<?php
session_start();
require_once('current_user.php');
require_once('Models/ClubDataSet.php');
require_once('Models/UserDataSet.php');
require_once('Models/InterestDataSet.php');

$clubDataSet = new ClubDataSet();
$userDataSet = new UserDataSet();
$interestDataSet = new InterestDataSet();

$user = $userDataSet->fetchUser($currentUserId);
if ($user === null) {
    http_response_code(404);
    exit('User not found');
}

$view = new stdClass();
$view->pageTitle = 'Start a club - ClubHub';
$view->activePage = 'discover';
$view->user = $user;

//The tags come from the shared 'interests' table as the Edit profile page, so an interest
//added there can be used as a club tag, and a tag added here shows up on Edit profile too.
//'Beginner welcome' describes a club, not a user so it is only here
$clubOnlyTags = ['Beginners welcome'];
$view->availableTags = array_merge($interestDataSet->fetchAllNames(), $clubOnlyTags);
$maxTags = 3;
$maxDescription = 300;

$view->errors = [];
$view->form = ['name' => '', 'description' => '', 'tags' => []];


//create button
if (isset($_POST['createClub'])) {

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    //tags: the ticked boxes, plus anything typed into the 'add you own tag' box
    $submittedTags = (array) ($_POST['tags'] ?? []);
    if (trim($_POST['new_tag'] ?? '') !== '') {
        $submittedTags[] = trim($_POST['new_tag']);
    }

    $known = array_map('mb_strtolower', $view->availableTags); //lower case so 'games' matches 'Games'
    $tags = [];  //tags that already exist in the database
    $pendingTags = []; //brand-new ones - only saved if the whole form is valid
    foreach ($submittedTags as $raw) {
        $tag = preg_replace('/\s+/u', ' ', trim((string) $raw)); //collapse extra spaces
        if ($tag === '') {
            continue;
        }
        $index = array_search(mb_strtolower($tag), $known, true);
        if ($index !== false) {
            $tags[] = $view->availableTags[$index];  //use the spelling already stored
        } elseif (!preg_match('/^[\p{L}\p{N} \'&-]{2,30}$/u', $tag)) {
            //no commas: club tags are stored as comma separated text
            $view->errors[] = "New tags must be 2-30 characters: letters, numbers, spaces, - ' or &.";
        } else {
            $pendingTags[mb_strtolower($tag)] = $tag;  //keyed by lower case so 'Chess' and chess count once
        }
    }

    if (count($pendingTags) > 3) {
        $view->errors[] = "You can create up to 3 new tags at a time.";
    }
    $tags = array_values(array_unique(array_merge($tags, array_values($pendingTags))));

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
        $tags = array_values(array_unique(array_map(
            function ($tag) use ($interestDataSet, $currentUserId, $pendingTags) {
                return isset($pendingTags[mb_strtolower($tag)])
                    ? $interestDataSet->findOrCreate($tag, $currentUserId) : $tag;
            }, $tags)));
        //stored as 'Games, Social' - the format Discover's tag filter expects
        $newClubId = $clubDataSet->createClub($name, $description, implode(',', $tags), $currentUserId);

        if ($newClubId === false) {
            $view->errors[] = 'A club called "' . $name . '" already exists.';
        } else {
            header('Location: view_club.php?id=' . $newClubId); //go to the new club
            exit;
        }
    }

    //something was wrong: show the new (not yet saved) tags as ticked boxes so nothing typed is lost
    foreach ($pendingTags as $newTag) {
        $view->availableTags[] = $newTag;
    }

    $view->form = ['name' => $name, 'description' => $description, 'tags' => $tags];
}

require_once('Views/create_club.phtml');