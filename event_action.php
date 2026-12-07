<?php
/*
 * event_action.php - shared 'I'm going' / 'Cancel' controller
 * posted to from view_club.phtml
 */
session_start();
require_once('current_user.php');
require_once('Models/EventsDataSet.php');


// only allow redirects back to one of our own pages
function safeReturn($path) {

    if (is_string($path) && preg_match('#^[a-zA-Z0-9_\-./?=&%+\[\]]+$#', $path)) {
        return $path;
    }
    return 'events.php';
}

$returnTo = safeReturn($_POST["returnTo"] ?? '');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $eventId = (int) ($_POST['eventId'] ?? 0);
    $eventsDataSet = new EventsDataSet();

    if (isset($_POST['attendEvent'])) {
        if ($eventsDataSet->rsvp($eventId, $currentUserId)) {
            $_SESSION['toast'] = "You've Registered";
        } else {
            $_SESSION['toast'] = "Couldn't register.";
        }
    }

    if (isset($_POST['cancelAttendance'])) {
        $eventsDataSet->cancelRsvp($eventId, $currentUserId);
        $_SESSION['toast'] = "Your RSVP has been Cancelled";
    }
}

header("Location: " . $returnTo);
exit;