<?php
/**
 * controller that handles the Join and Leave buttons for every page
 * It does the join/leave actions, then sends the person back to the page they came from
 */
session_start();
require_once('current_user.php');
require_once('Models/ClubDataSet.php');



//only accept form posts (someone typing the address just goes home)
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header('Location: index.php');
    exit;
}

//only allows redirects to pages on this site, never to another website
function safeReturn($url)
{
    //must look like 'page.php'
    if ($url === '' || preg_match('#^[a-zA-Z0-9_\-./?=&%+\[\]]+$#', $url) !== 1
        || strpos($url, '//') !== false || $url[0] === '/') {
        return 'index.php';
    }
    return $url;
}

$returnTo = safeReturn($_POST['returnTo'] ?? '');
$clubId = (int) ($_POST["clubId"] ?? 0);

$clubDataSet = new ClubDataSet();

//fetchClub returns null if the club doesn't exist; isMember() says if they are already in it
$club = $clubDataSet->fetchClub($clubId, $currentUserId);

if ($club !== null) {

    //JOIN: only if they are not a member (stops double joins)
    if (isset($_POST['joinButton']) && !$club->isMember()) {
        $clubDataSet->joinClub($clubId, $currentUserId);

        $_SESSION['toast'] = "You've joined " . $club->getName();
    }

    //LEAVE: only if they are a member, leader cannot leave their own club - needs to transfer ownership
    if (isset($_POST['leaveButton']) && $club->isMember()
        && $club->getLeaderId() != $currentUserId) {
        $clubDataSet->leaveClub($clubId, $currentUserId);

        $_SESSION['toast'] = "You've left " . $club->getName();
    }

}
header('Location: ' . $returnTo);
exit;