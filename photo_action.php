<?php
/*
 * photo_action.php, saves the pictures someone uploads in the Club Gallery
 * posted to from the "Add photos" form in Views/view_club.phtml
 * It checks who is uploading and what the files are, saves the good ones,
 * then sends the person back to the club page (same idea as club_action.php)
 */
session_start();
require_once('current_user.php');
require_once('Models/ClubDataSet.php');

// the rules for an upload
$maxFiles = 10;                         // most pictures in one go
$maxBytes = 2 * 1024 * 1024;            // 2 MB each (PHP's default limit is also 2 MB)
$allowedTypes = [                       // real picture types we accept => the file ending we save them with
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

// only accept form posts (someone typing the address just goes home)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// the club comes from the form's address: photo_action.php?clubId=1
$clubId = (int) ($_GET['clubId'] ?? 0);

// we always send them back to this club's page, at the gallery
$returnTo = 'view_club.php?id=' . $clubId . '#club-gallery';

$clubDataSet = new ClubDataSet();
$club = $clubDataSet->fetchClub($clubId, $currentUserId);

// the club must exist
if ($club === null) {
    header('Location: index.php');
    exit;
}

// only members and the leader may add photos (checked here on the server, not just by hiding the button)
$isLeader = ($club->getLeaderId() == $currentUserId);
if (!$club->isMember() && !$isLeader) {
    $_SESSION['toast'] = 'Join the club to add photos.';
    header('Location: ' . $returnTo);
    exit;
}

// if everything sent was bigger than the server allows, PHP throws it all away and $_FILES is empty
$postMax = (int) ini_get('post_max_size') * 1024 * 1024;   // '8M' becomes 8 x 1024 x 1024 bytes
if (empty($_FILES['photos']) && !empty($_SERVER['CONTENT_LENGTH']) && $_SERVER['CONTENT_LENGTH'] > $postMax) {
    $_SESSION['toast'] = 'Those pictures are too big. Each one must be under 2 MB.';
    header('Location: ' . $returnTo);
    exit;
}

// nothing chosen
if (empty($_FILES['photos']) || empty($_FILES['photos']['name'][0])) {
    $_SESSION['toast'] = 'Please choose at least one picture.';
    header('Location: ' . $returnTo);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);   // looks inside a file to see what it really is
$added = 0;                               // how many pictures were saved
$skipped = 0;                             // how many were rejected

$howMany = count($_FILES['photos']['name']);
for ($i = 0; $i < $howMany; $i++) {

    // too many in one go: ignore the extras
    if ($i >= $maxFiles) {
        $skipped++;
        continue;
    }

    $tmpName = $_FILES['photos']['tmp_name'][$i];   // where PHP put the file for now
    $error   = $_FILES['photos']['error'][$i];      // 0 means the upload itself worked
    $size    = $_FILES['photos']['size'][$i];       // size in bytes

    // the upload failed, or it is too big
    if ($error !== UPLOAD_ERR_OK || $size > $maxBytes || $size === 0) {
        $skipped++;
        continue;
    }

    // it must really have come from an upload (not a path someone made up)
    if (!is_uploaded_file($tmpName)) {
        $skipped++;
        continue;
    }

    // check what the file REALLY is. The file name can lie, the contents cannot
    $type = $finfo->file($tmpName);
    if (!isset($allowedTypes[$type]) || getimagesize($tmpName) === false) {
        $skipped++;
        continue;
    }

    // give it a new random name, so nobody can overwrite another picture or sneak in a .php file
    $newName = 'club' . $clubId . '_' . bin2hex(random_bytes(6)) . '.' . $allowedTypes[$type];
    $filePath = 'images/gallery/' . $newName;

    // move it from PHP's temporary place into the gallery folder, then record it in the database
    if (move_uploaded_file($tmpName, $filePath)) {
        if ($clubDataSet->addClubPhoto($clubId, $filePath, $currentUserId)) {
            $added++;
        } else {
            unlink($filePath);   // the database said no, so do not leave a picture nobody can see
            $skipped++;
        }
    } else {
        $skipped++;
    }
}

// build the message shown once at the bottom of the page (the footer shows $_SESSION['toast'])
if ($added > 0 && $skipped === 0) {
    if ($added === 1) {
        $_SESSION['toast'] = 'Photo added.';
    } else {
        $_SESSION['toast'] = $added . ' photos added.';
    }
} elseif ($added > 0) {
    $_SESSION['toast'] = $added . ' added, ' . $skipped . ' skipped (only JPG, PNG or WEBP pictures under 2 MB).';
} else {
    $_SESSION['toast'] = 'No photos added. Use JPG, PNG or WEBP pictures under 2 MB.';
}

header('Location: ' . $returnTo);
exit;