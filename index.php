<?php //controller for Home page

session_start();
require_once('current_user.php');
require_once('Models/UserDataSet.php');
require_once('Models/ClubDataSet.php');
require_once('Models/EventsDataSet.php');
require_once('Models/InterestDataSet.php');


$view = new stdClass();
$view->pageTitle = 'ClubHub';
$view->activePage = 'discover';


$userDataSet = new UserDataSet();
$clubDataSet = new ClubDataSet();
$eventsDataSet = new EventsDataSet();
$interestDataSet = new InterestDataSet();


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

// Stores an error message if the account setup cannot be saved
$view->setupError = '';

// Checks if the user has submitted the account setup form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['completeSetup'])) {

    // Gets the information entered by the user
    $name = trim($_POST['name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $interests = $_POST['interests'] ?? [];
    $interests = array_values(array_intersect(
        $interestDataSet->fetchAllNames(), (array) ($_POST['interests'] ?? [])));

    // Checks that the required information has been entered
    if ($name !== '' && $department !== '' && is_array($interests)) {

        // Saves the account details for the current user
        $saved = $userDataSet->completeSetup(
            $currentUserId,
            $name,
            $department,
            $location,
            $interests
        );

        // Reloads the homepage after the setup has been saved
        if ($saved) {
            header('Location: index.php');
            exit;
        }

        $view->setupError = 'Unable to save your account setup. Please try again.';

    } else {

        $view->setupError = 'Please enter your name and department.';

    }
}

// Gets the user's setup status to check if the pop up should appear
$view->setupDone = $view->user->getSetupDone();
require_once('Views/index.phtml');
