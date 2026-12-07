<?php
/**
 * controller for member view
 * allows user to view what clubs they are a part of
 */

session_start();
require_once('current_user.php');
require_once('Models/ClubDataSet.php');
require_once('Models/UserDataSet.php');

$view = new stdClass();
$view->pageTitle = "Member";
$view->activePage = "my clubs";



$userDataSet = new UserDataSet();
$clubDataSet = new ClubDataSet();


// for the header
$view->user = $userDataSet->fetchUser($currentUserId);

// clubs they're a member of
$view->clubs = $clubDataSet->fetchMemberClubs($currentUserId);

require_once('Views/member.phtml');