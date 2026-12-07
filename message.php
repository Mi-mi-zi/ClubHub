<?php

session_start();
require_once('Models/ClubDataSet.php');


$userId = 1; //uses the same test user as the page the message came from
if (isset($_SESSION['user_id'])){
    $userId = (int) $_SESSION['user_id'];
}
if (isset($_POST['as'])){
    $userId = (int) $_POST['as'];
}

//only accepts form posts
if ($_SERVER['REQUEST_METHOD'] !== 'POST'){
    http_response_code(400);
    exit('Bad request');
}

$clubId = 0;
if (isset($_POST['club_id'])){
    $clubId = (int) $_POST['club_id'];
}

$body = '';
if (isset($_POST['body'])){
    $body = $_POST['body'];
}

//only send people back to pages we know (this stops open redirects)
$returnTo = 'view_club';
if (isset($_POST['return_to'])){
    if ($_POST['return_to'] === 'leader' || $_POST['return_to'] === 'member') {
        $returnTo = $_POST['return_to'];
    }

}

$clubDataSet = new ClubDataSet();
$club = $clubDataSet->fetchClub($clubId, $userId);
if ($club === null){
    http_response_code(400);
    exit('Club not found');
}

//only members and the leader can post
$canPost = $club->isMember() || $club->getLeaderId() == $userId;
if (!$canPost){
    $_SESSION['chat_error'] = 'Join the club to post messages.';
} elseif (!$clubDataSet->postMessage($clubId, $userId, $body)){
    $_SESSION['chat_error'] = 'Messages must be between 1 and 1000 characters.';
}

// go back to the chat (POST-redirect-GET, so refreshing does not post twice)
header('Location: ' . $returnTo . '.php?id=' . $clubId . '&as=' . $userId . '#chat');
exit;
