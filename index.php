<?php //controller for Home page
session_start();


require_once('Models/UserDataSet.php');
require_once('Models/ClubDataSet.php');
require_once('Models/EventsDataSet.php');



$view = new stdClass();
$view->pageTitle = 'ClubHub';
$view->activePage = 'discover';

// fixed user
$currentUserId = 1;

$userDataSet = new UserDataSet();
$clubDataSet = new ClubDataSet();
$eventsDataSet = new EventsDataSet();

// join button
//if (isset($_POST['joinButton'])) {
//    $clubDataSet->joinClub((int) $_POST['clubId'], $currentUserId);
//
//    header('Location: index.php?' . http_build_query([
//        'search' => $_GET['search'] ?? '',
//            'tag' => $_GET['tag'] ?? 'All',
//            'sort' => $_GET['sort'] ?? 'active',
//        ])); //reloads as joined
//    exit;
//}

// reads filters
$view->search = $_GET['search'] ?? '';
$view->tag = $_GET['tag'] ?? 'All';
$view->sort = $_GET['sort'] ?? 'active';

// ---- Data for the page ----
$view->user      = $userDataSet->fetchUser($currentUserId);   // a UserData object
$view->tags      = $clubDataSet->fetchAllTags();
$view->clubs     = $clubDataSet->fetchClubs($view->search, $view->tag, $view->sort, $currentUserId);
$view->clubCount = count($view->clubs);
$view->events    = $eventsDataSet->fetchEventsThisWeek();
$view->suggested = $clubDataSet->fetchSuggestedClubs($currentUserId, $view->user->getInterests());

require_once('Views/index.phtml');
