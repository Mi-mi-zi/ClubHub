<?php // controller for the View club page


session_start();
require_once('Models/ClubDataSet.php');
require_once('Models/UserDataSet.php');


// TEMP: no login yet, so pick a test user.
// Default is Sarah (id 1). Add &as=2 to the URL to be Tom (the Climbing Club leader).
// Replace these lines with Auth::requireLogin() once Auth.php exists.
$userId = 1;
if (isset($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];
}
if (isset($_GET['as'])) {
    $userId = (int) $_GET['as'];
    $_SESSION['user_id'] = $userId; //remembers the test use while clikcing around
}

// Which club to show, from the link e.g. view_club.php?id=1
$clubId = 0;
if (isset($_GET['id'])) {
    $clubId = (int) $_GET['id'];
}

$clubDataSet = new ClubDataSet();
$club = $clubDataSet->fetchClub($clubId, $userId);
if ($club === null) {
    http_response_code(404);
    exit('Club not found');
}

$view = new stdClass();
$view->pageTitle = $club->getName();

$view->club = $club;                                        // ClubData object
$view->events = $clubDataSet->fetchUpcomingEvents($clubId);
$view->messages = $clubDataSet->fetchMessages($clubId);
$view->isMember = $club->isMember();
$view->isLeader = ($club->getLeaderId() == $userId);

$userDataSet = new UserDataSet();
$view->user = $userDataSet->fetchUser($userId);

$currentUserId = $userId; //the shared header uses this for notfications
$chat = $clubDataSet->fetchChat($club, $userId, 'view_club'); //US11 club chat

require_once('Views/view_club.phtml'); // controller for the View club page

