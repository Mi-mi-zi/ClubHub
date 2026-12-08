<?php

/*
 * leader.php - Club leader dashboard (controller)
 * URL: leader.php?id=1
 *
 * only the club's leader can open this page
 * handles two forms that post back to this page
 * action = update_club ->US13 edit club details
 * action = create_event ->US14 plan an event
 *
 * Then loads Views/leader.phtml to display the page
 * */

session_start();
require_once('current_user.php');
require_once('Models/ClubDataSet.php');
require_once('Models/EventsDataSet.php');
require_once('Models/UserDataSet.php');
require_once('Models/NotificationDataSet.php');


//which club: (from the link, or from the hidden field when a form is submitted
$clubId = 0;
if (isset($_GET['id'])){
    $clubId = (int) $_GET['id'];
}
if (isset($_POST['club_id'])){
    $clubId = (int) $_POST['club_id'];
}

$clubDataSet = new ClubDataSet();
$eventsDataSet = new EventsDataSet();
$notificationDataSet = new NotificationDataSet();
$userDataSet = new UserDataSet();


$ledClubs = $clubDataSet->fetchLedClubs($userId);
if (count($ledClubs) === 0) {
    $_SESSION['toast'] = "You don't lead any clubs yet. Start one from the Discover page.";
    header('Location: index.php');
    exit;
}
//echo "DEBUG: user = $userId, club=$clubId<br>";
////TEMP: if the user doesn't lead a club, show Climbing Club so te page can be tested
if ($clubId === 0){
    $clubId = (int) $ledClubs[0]['id'];
}

//Club must exist
$clubData = $clubDataSet->fetchClub($clubId, $userId);
if ($clubData === null){
    http_response_code(404);
    exit('Club not found');
}

//Only the header may manager the club (checked on the server, not just by hiding links)
if($clubData->getLeaderId() != $userId){
    $_SESSION['toast'] = 'Only the club leader can manage this club.';
    header('Location: view_club.php?id=' . $clubId);
    exit;
}

//Handles the forms (POST), then redirect back so a refresh doesn't resubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST'){
    $action =  '';
    if (isset($_POST['action'])){
        $action = $_POST['action'];
    }

    //US13: save club details
    if ($action === 'update_club'){
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);


        $tags = [];
        foreach (explode(',', $_POST['tags']) as $oneTag) {
            if (trim($oneTag) !== '') {
                $tags[] = trim($oneTag);
            }
        }

        if ($name === '' || $description === ''){
            $_SESSION['flash_error'] = 'Club name and description are required.';
        } elseif (!$clubDataSet->updateClub($clubId, $name, $description, $tags)){
            $_SESSION['flash_error'] = 'Another club already has the name "' . $name . '".';
        } else {
            $_SESSION['flash_success'] = 'Club details saved.';
        }
    }

    //US14: create an event
    if ($action === 'create_event'){
        $title = trim($_POST['title']);
        $location = trim($_POST['location']);
        $date = $_POST['event_date']; //e.g. 2026-12-10
        $time = $_POST['event_time']; //e.g. 18:30


        //Blank capacity = no limit (stored as NULL)
        $capacity = null;
        if (isset($_POST['capacity']) && $_POST['capacity'] !== ''){
            $capacity = (int) $_POST['capacity'];
        }

        //the form is in UK time; the database stores UTC
        $startsAt = DateTime::createFromFormat('Y-m-d H:i', $date . ' '
            . $time, new DateTimeZone('Europe/London'));
        if ($title === '' || $location === '') {
            $_SESSION['flash_error'] = 'Event name and location are required.';
        } elseif ($startsAt === false){
            $_SESSION['flash_error'] = 'Please enter a valid date and time.';
        } elseif ($startsAt <= new DateTime('now', new DateTimeZone('Europe/London'))){
            $_SESSION['flash_error'] = 'The event must be in the future.';}
        elseif ($capacity !== null && $capacity < 1){
            $_SESSION['flash_error'] = 'Capacity must be 1 or more, or left blank for no limit.';
        } else {
            $startsAt->setTimeZone(new DateTimeZone('UTC'));
            $eventsDataSet->createEvent($clubId, $title, $startsAt->format('Y-m-d H:i:s'),
                $location, $capacity, $userId);
            $_SESSION['flash_success'] = 'Event "' . $title . '" created.';
        }
    }

    //edit or cancel an existing event
    if ($action === 'update_event' || $action === 'cancel_event') {
        $eventId = (int) ($_POST['event_id'] ?? 0 );
        $existing = $eventsDataSet->fetchEvent($eventId);

        // the event must belong to the club this leader runs
        if ($existing === null || (int) $existing['club_id'] !== (int) $clubId) {
            $_SESSION['flash_error'] = 'That event could not be found.';

        } elseif ($action === 'cancel_event') {
            $eventsDataSet->notifyAttendees($eventId, 'event_cancelled',
                'The event "' . $existing['title'] . '" has been cancelled.',
                'view_club.php?id=' . $clubId, $userId);
            $eventsDataSet->cancelEvent($eventId);
            $_SESSION['flash_success'] = 'Event "' . $existing['title'] . '" cancelled.';

        } else {
            $title = trim($_POST['title'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $capacity = null;
            if (isset($_POST['capacity']) && $_POST['capacity'] !== '') {
                $capacity = (int) $_POST['capacity'];
            }
            $startsAt = DateTime::createFromFormat('Y-m-d H:i',
                ($_POST['event_date'] ?? '') . ' ' . ($_POST['event_time'] ?? ''),
                new DateTimeZone('Europe/London'));

            if ($title === '' || $location === '') {
                $_SESSION['flash_error'] = 'Event name and location are required.';
            } elseif ($startsAt === false) {
                $_SESSION['flash_error'] = 'Please enter a valid date and time.';
            } elseif ($startsAt <= new DateTime('now', new DateTimeZone('Europe/London'))) {
                $_SESSION['flash_error'] = 'The event must be in the future.';
            } elseif ($capacity !== null && $capacity < (int) $existing['going']) {
                $_SESSION['flash_error'] = $existing['going'] . ' people have already registered.';
            } elseif ($capacity !== null && $capacity < 1) {
                $_SESSION['flash_error'] = 'Capacity must be 1 or more, or left blank for no limit.';
            } else {
                $startsAt->setTimeZone(new DateTimeZone('UTC'));
                $eventsDataSet->updateEvent($eventId, $title, $startsAt->format('Y-m-d H:i:s'),
                    $location, $capacity);
                $eventsDataSet->notifyAttendees($eventId, 'event_updated',
                    'The event "' . $title . '" has been updated.',
                    'view_club.php?id=' . $clubId, $userId);
                $_SESSION['flash_success'] = 'Event "' . $title . '" updated.';
            }
        }
    }

    //remove a member, or hand the club over to another member
    if ($action === 'remove_member' || $action === 'transfer_leader') {
        $memberId = 0;
        if (isset($_POST['member_id'])) {
            $memberId = (int)$_POST['member_id'];
        }

        //fetchClub with the member's id tells us if they're in this club
        $memberClub = $clubDataSet->fetchClub($clubId, $memberId);
        $memberUser = $userDataSet->fetchUser($memberId);

        if ($memberId === 0 || $memberId === $userId || $memberClub === null
            || !$memberClub->isMember() || $memberUser === null) {

            $_SESSION['flash_error'] = 'That member could not be found.';
        } elseif ($action === 'remove_member') {
            $clubDataSet->leaveClub($clubId, $memberId);
            $notificationDataSet->notifyUser($memberId, 'event_cancelled', $clubId,
            'You have been removed from ' . $clubData->getName() . '.',
                    'view_club.php?id=' . $clubId);
            $_SESSION['flash_success'] = $memberUser->getName() . ' has been removed from the club.';
        } elseif
        ($clubDataSet->transferLeadership($clubId, $memberId)) {
            $notificationDataSet->notifyUser($memberId, 'club_created', $clubId,
            'You are now the leader of ' . $clubData->getName() . '.',
                'leader.php?id=' . $clubId);
            //they're no longer the leader, so the dashboard would block them: go to the club page
            $_SESSION['toast'] = $memberUser->getName() . ' is now the leader of ' . $clubData->getName() . '.';
            header('Location: view_club.php?id=' . $clubId);
            exit;
        } else {
            $_SESSION['flash_error'] = 'Leadership could not be transferred.';
        }
    }


    header('Location: leader.php?id=' . $clubId);
    exit;
}
//Get the data for th page (GET)
//Club details, in the shape Views/leader.phtml expect
$club = [
    'id' =>$clubData->getId(),
    'name' => $clubData->getName(),
    'description' => $clubData->getDescription(),
    'tags' => implode(', ', $clubData->getTags()),
    'leader_id' => $clubData->getLeaderId(),
    'members' => $clubData->getMemberCount(),
    'departments' => $clubData->getDepartmentCount(),
];

//Upcoming events
$events = [];
foreach ($eventsDataSet->fetchClubEvents($clubId) as $event){
    //stored in UTC, shown in UK time
    $ukTime = new DateTime($event->getStartsAt(), new DateTimeZone('UTC'));
    $ukTime->setTimeZone(new DateTimeZone('Europe/London'));

    $events[] = [
        'id' => $event->getId(),
        'title' => $event->getTitle(),
        'starts_at' => $ukTime->format('Y-m-d H:i:s'),
        'location' => $event->getLocation(),
        'capacity' => $event->getCapacity(),
        'going' => $event->getGoing(),
        'attendees' => $eventsDataSet->fetchAttendees($event->getId()),
    ];
}

//members (leader first)
$members = $clubDataSet->fetchMembers($clubId);

//member search box: keep only members whose name or department contains the search text
$memberSearch = '';
if (isset($_GET['member_search'])){
    $memberSearch = trim($_GET['member_search']);
}
if ($memberSearch !== ''){
    $matchingMembers = [];
    foreach ($members as $member){
        if (stripos($member['name'], $memberSearch)!== false
            || stripos($member['department'], $memberSearch) !== false) {
            $matchingMembers[] = $member;
        }

    }
    $members = $matchingMembers;
}

//one-off messages from the last form submit
$successMessage = '';
$errorMessage = '';
if (isset($_SESSION['flash_success'])){
    $successMessage = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}
if (isset($_SESSION['flash_error'])){
    $errorMessage = $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

$view = new stdClass();
$view->pageTitle = 'Manage ' . $club['name'];
$view->activePage = 'leader';
$view->user = $userDataSet->fetchUser($userId);


//US11: club chat at the bottom of the dashboard (fetchChat needs the ClubData object)
$clubData = $clubDataSet->fetchClub($club['id'], $userId);
$chat = $clubDataSet->fetchChat($clubData, $userId, 'leader');
require_once('Views/leader.phtml');
