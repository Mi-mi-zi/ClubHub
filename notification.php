<?php
/**
 * controller for notifications
 *  - notification.php?id=5   marks that notification read, then opens its page
 *  - POST markAllRead        marks every notification read, then goes back
 */
session_start();
require_once('Models/NotificationDataSet.php');

// no login so use a fixed user for now
$currentUserId = 1;

$notificationDataSet = new NotificationDataSet();

// only allow going back to a page on this site (not "//evil.com" or "http://...")
function safeReturn($url)
{
    if (is_string($url) && preg_match('/^[A-Za-z0-9_\-]+\.php(\?[^\s]*)?$/', $url)) {
        return $url;
    }
    return 'index.php';
}

// "Mark all as read" button
if (isset($_POST['markAllRead'])) {
    $notificationDataSet->markAllRead($currentUserId);
    header('Location: ' . safeReturn($_POST['returnTo'] ?? ''));
    exit;
}

// clicking a notification
if (isset($_GET['id'])) {
    $notification = $notificationDataSet->fetchNotification((int) $_GET['id'], $currentUserId);

    if ($notification !== null) {
        $notificationDataSet->markRead($notification->getId(), $currentUserId);
        header('Location: ' . safeReturn($notification->getLink()));
        exit;
    }
}

header('Location: index.php');
exit;
