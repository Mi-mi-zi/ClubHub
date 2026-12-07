<?php
/*
 * How to switch user: open any page once with ?as=<user id>
 * The choice is remembered in the session, with nothing, user 1 is used (Sarah)
 */
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['as'])) {
    $_SESSION['user_id'] = (int) $_GET['as'];
}

$currentUserId = 1;
if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0) {
    $currentUserId = (int) $_SESSION['user_id'];
}
$userId = $currentUserId; // come controllers use this name