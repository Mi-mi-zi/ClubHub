<?php
/**
 * controller for member view
 * allows user to view what clubs they are a part of
 */

session_start();
require_once('Models/ClubDataSet.php');
require_once('Models/UserDataSet.php');

$view = new stdClass();
$view->pageTitle = "Member";
$view->activePage = "myclubs";

// no login so user a fixed user for now
$currentUserId = 1;

$userDataSet = new UserDataSet();
$clubDataSet = new ClubDataSet();

// leave button
//if (isset($_POST['leaveButton'])) {
//    $club = $clubDataSet->fetchClub((int)$_POST['clubId'], $currentUserId);
//
//    // only leave if the club exists, if theyre in it, and if they arent leader
//    if ($club !== null && $club->isMember() && $club->getLeaderId() !== $currentUserId) {
//        $clubDataSet->leaveClub($club->getId(), $currentUserId);
//    }
//
//    // reload so the club leaves the list
//    header('Location: member.php');
//    exit;
//}

// for the header
$view->user = $userDataSet->fetchUser($currentUserId);

// clubs they're a member of
$view->clubs = $clubDataSet->fetchMemberClubs($currentUserId);

require_once('Views/member.phtml');