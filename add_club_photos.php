<?php
/*
 * Run it ONCE in the browser:  localhost:8000/add_club_photos.php
 * It adds the club_photos table to the EXISTING database (it does not delete anything,
 * unlike seed.php) and links each club to its pictures in images/gallery/.
 * Safe to run again: a club that already has photos is skipped.
 * Same idea as add_profile_columns.php.
 */
require_once('Models/Database.php');

$db = Database::getInstance()->getdbConnection();

// 1. The table: one row per picture, saying which club it belongs to
$db->exec("CREATE TABLE IF NOT EXISTS club_photos (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    club_id      INTEGER NOT NULL REFERENCES clubs(id),
    file_path    TEXT NOT NULL,
    caption      TEXT NOT NULL DEFAULT '',
    uploaded_by  INTEGER NOT NULL REFERENCES users(id),
    uploaded_at  TEXT NOT NULL
)");
echo "club_photos table: ready<br>";

// 2. Which picture files belong to which club
// club name => start of the file names in images/gallery/ (e.g. climbing_1.jpg ... climbing_5.jpg)
$galleryClubs = [
    'Climbing Club'    => 'climbing',
    'Chess Club'       => 'chess',
    'Running Club'     => 'running',
    'Book Club'        => 'book',
    'Photography Club' => 'photography',
    'Choir'            => 'choir',
];

$findClub    = $db->prepare("SELECT id, leader_id FROM clubs WHERE LOWER(name) = LOWER(:name)");
$countPhotos = $db->prepare("SELECT COUNT(*) FROM club_photos WHERE club_id = :clubId");
$addPhoto    = $db->prepare("INSERT INTO club_photos (club_id, file_path, caption, uploaded_by, uploaded_at)
                             VALUES (:clubId, :filePath, '', :uploadedBy, :uploadedAt)");

foreach ($galleryClubs as $clubName => $prefix) {

    // find the club by its name
    $findClub->execute([':name' => $clubName]);
    $club = $findClub->fetch(PDO::FETCH_ASSOC);
    if ($club === false) {
        echo "$clubName: no club with that name, skipped<br>";
        continue;
    }

    // skip it if it already has photos (so running this twice does not add them twice)
    $countPhotos->execute([':clubId' => $club['id']]);
    if ($countPhotos->fetchColumn() > 0) {
        echo "$clubName: already has photos, skipped<br>";
        continue;
    }

    // add pictures 1 to 5, as long as the file really exists in images/gallery/
    $added = 0;
    for ($n = 1; $n <= 5; $n++) {
        $filePath = 'images/gallery/' . $prefix . '_' . $n . '.jpg';
        if (file_exists($filePath)) {
            $addPhoto->execute([
                ':clubId'     => $club['id'],
                ':filePath'   => $filePath,
                ':uploadedBy' => $club['leader_id'],                          // the club leader "uploaded" them
                ':uploadedAt' => gmdate('Y-m-d H:i:s', strtotime('-' . (10 - $n) . ' days')),
            ]);
            $added++;
        }
    }
    echo "$clubName: added $added photos<br>";
}

echo "Done.";