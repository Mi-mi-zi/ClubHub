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

require_once("Views/profile.phtml");
