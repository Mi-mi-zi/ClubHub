<?php

session_start();
require_once('current_user.php');
require_once("Models/UserDataSet.php");
require_once("Models/ClubDataSet.php");
require_once("Models/EventsDataSet.php");

$view = new stdClass();

$view->pageTitle = "My Profile";
$view->activePage = "profile";



$userDataSet = new UserDataSet();
$clubDataSet = new ClubDataSet();
$eventsDataSet = new EventsDataSet();

$userData = $userDataSet->fetchUser($currentUserId);

if ($userData === null) {
    header("Location: index.php");
    exit;
}

$view->user = $userData;

$user = [
    "id"=>$userData->getId(),
    "name"=>$userData->getName(),
    "department"=>$userData->getDepartment(),
    "interests"=>implode("," , $userData->getInterests()),
    "location"=>$userData->getLocation(),
    "vibe_tags"=>implode("," , $userData->getVibeTags()),
    "created_at"=>$userData->getCreatedAt(),
];

$myClubs = [];

$allClubs = $clubDataSet->fetchClubs("", "All", "name", $currentUserId);

foreach ($allClubs as $club) {

    if($club->isMember()){
        $myClubs[] = [
            "id"=>$club->getId(),
            "name"=>$club->getName(),
            "tags"=>implode("," , $club->getTags()),
            "leader_id"=>$club->getLeaderId(),
            "members"=>$club->getMemberCount(),
            "next_event" => $club->getNextEvent(),
        ];
    }
}

$myEvents = $eventsDataSet->fetchUserEvents($currentUserId);

$stats = $userDataSet->fetchProfileStats($currentUserId);

//each achievememt is unlocked when the user's number reaches its target
//'icon' is the Bootstrap icon shown when it's unlocked
$achievements = [
    ['name' => 'First Steps', 'description' => 'Join your first club',
        'icon' => 'bi-person-walking', 'unlocked' => $stats['clubs_joined'] >= 1],
    ['name' => 'Getting Involved', 'description' => 'Attend your first event',
        'icon' => 'bi-ticket-perforated', 'unlocked' => $stats['events_attended'] >= 1],
    ['name' => 'Conversation Starter', 'description' => 'Post your first messages',
        'icon' => 'bi-chat-dots', 'unlocked' => $stats['messages_posted'] >= 1],
    ['name' => 'Community Explorer', 'description' => 'Join three different clubs',
        'icon' => 'bi-compass', 'unlocked' => $stats['clubs_joined'] >= 3],
    ['name' => 'Regular Attendee', 'description' => 'Attend five events',
        'icon' => 'bi-star', 'unlocked' => $stats['events_attended'] >= 5],
    ['name' => 'Community Leader', 'description' => 'Create your first club',
        'icon' => 'bi-award', 'unlocked' => $stats['clubs_led'] >= 1],
    ['name' => 'Cross-Team Connector', 'description' => 'Join a club with members from three or more departments',
        'icon' => 'bi-people', 'unlocked' => $stats['mixed_clubs'] >= 1],

];

require_once("Views/profile.phtml");
