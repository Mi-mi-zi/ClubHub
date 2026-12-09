<?php // controller for the View club page


session_start();
require_once('current_user.php');
require_once('Models/ClubDataSet.php');
require_once('Models/UserDataSet.php');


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
$view->photos = $clubDataSet->fetchClubPhotos($clubId);  // the club's pictures from the club_photos table, for the gallery
$view->isMember = $club->isMember();
$view->isLeader = ($club->getLeaderId() == $userId);

$userDataSet = new UserDataSet();
$view->user = $userDataSet->fetchUser($userId);


$chat = $clubDataSet->fetchChat($club, $userId, 'view_club'); //US11 club chat

require_once('Views/view_club.phtml'); // controller for the View club page