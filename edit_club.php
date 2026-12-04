<?php
// Controller for the edit club page

session_start();                                            // lets us read the session

require_once('Models/ClubDataSet.php');                     // the clubs
require_once('Models/UserDataSet.php');                     // the user (the header shows their initials)

// Retrieves the club ID
$clubId = (int) ($_GET['id'] ?? 0);                         // from the link edit_club.php?id=1, or 0 if there isn't one

// Temporary test user until login is connected
$userId = $_SESSION['user_id'] ?? 2;                        // user 2 (Tom) leads Climbing Club
$currentUserId = $userId;                                   // the shared header reads this name, so give it the same value

$clubDataSet = new ClubDataSet();                           // talks to the clubs in the database
$userDataSet = new UserDataSet();                           // talks to the users in the database

$club = $clubDataSet->fetchClub($clubId, $userId);          // this club as a ClubData object, or null if the id doesn't exist
if ($club === null) {                                       // no such club
    http_response_code(404);                                // tell the browser "not found"
    exit('Club not found');                                 // stop here
}

if ($club->getLeaderId() != $userId) {                      // only the club leader may edit it
    header('Location: view_club.php?id=' . $clubId);        // everyone else goes back to the club page
    exit;                                                   // stop here
}

$view = new stdClass();                                     // everything the page needs goes in here
$view->pageTitle = 'Edit club';                             // text in the browser tab
$view->activePage = 'leader';                               // highlights the menu item
$view->user = $userDataSet->fetchUser($userId);             // a UserData object (the header calls getInitials() on it)
$view->club = $club;                                        // the view shows this club's current name, description and tags
$view->tags = $clubDataSet->fetchAllTags();                 // every tag that exists, so the view can show the checkboxes
$view->errors = [];                                         // problems to show above the form (empty = none)

if (isset($_POST['saveChanges'])) {                         // the Save changes button was pressed
    $name = trim($_POST['name'] ?? '');                     // the typed name, without spaces at the ends
    $description = trim($_POST['description'] ?? '');       // the typed description
    // only keep ticked tags that really exist (stops anyone sending made-up tags)
    $chosenTags = array_values(array_intersect($view->tags, (array) ($_POST['tags'] ?? [])));

    if ($name === '') {                                     // name is empty
        $view->errors[] = 'Please enter a club name.';
    } elseif (mb_strlen($name) > 100) {                     // name is too long
        $view->errors[] = 'The club name is too long.';
    }
    if ($description === '') {                              // description is empty
        $view->errors[] = 'Please enter a description.';
    }
    if (empty($chosenTags)) {                               // nothing ticked
        $view->errors[] = 'Please choose at least one category.';
    }

    if (empty($view->errors)) {                             // no problems, so save
        $saved = $clubDataSet->updateClub($clubId, $name, $description, $chosenTags);
        if ($saved) {                                       // it worked
            header('Location: view_club.php?id=' . $clubId);    // go back to the club page
            exit;                                           // stop here
        } else {                                            // it failed: another club already has that name
            $view->errors[] = 'Another club already uses that name.';
        }
    }
}

require_once('Views/edit_club.phtml');                      // show the page