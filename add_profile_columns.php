<?php
require_once('Models/Database.php');

$db = Database::getInstance()->getdbConnection();

//columns the profile page needs, and their types
$needed = [
    'location' => 'TEXT',
    'interests' => 'TEXT',
    'vibe_tags' => 'TEXT',
    'profile_picture' => 'TEXT',

];

//ask SQLte which columns the user table already has
$existing = [];
foreach ($db->query("PRAGMA table_info(users)") as $col) {
    $existing[] = $col['name'];
}

foreach ($needed as $name => $type) {
    if (in_array($name, $existing)) {
        echo "$name: already there<br>";
    }else {
        $db->exec("ALTER TABLE users ADD COLUMN $name $type");
        echo "$name: added<br>";
    }
}

echo "Done.";