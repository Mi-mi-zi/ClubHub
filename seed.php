<?php
/*
 * seed.php
 *
 * Rebuilds clubhub.sqlite from schema.sql and fills it with sample data.
 * Run from the project root:   php seed.php
 * Run it again any time to reset the data (always do this before the demo).
 *
 * Instead of deleting the .sqlite file (Windows/PhpStorm often keeps it locked),
 * it drops every table and recreates them from schema.sql.
 */

$dbFile = __DIR__ . '/clubhub.sqlite';
$schemaFile = __DIR__ . '/schema.sql';

if (!file_exists($schemaFile)) {
    exit("schema.sql not found next to seed.php\n");
}

$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ---- 1. Drop every existing table and index ---------------------------------
$db->exec('PRAGMA foreign_keys = OFF');
$tables = $db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'")
    ->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    $db->exec('DROP TABLE IF EXISTS "' . $table . '"');
}

// ---- 2. Recreate the tables from schema.sql ----------------------------------
$db->exec(file_get_contents($schemaFile));
$db->exec('PRAGMA foreign_keys = ON');

// ---- Helpers -------------------------------------------------------------------
// All times are stored in UTC as 'YYYY-MM-DD HH:MM:SS'.
function utcNow(): string
{
    return gmdate('Y-m-d H:i:s');
}

// A UK-time date relative to today, converted to UTC, e.g. inDays(2, '18:00').
// Relative dates mean the events are always in the future whenever you run this.
function inDays(int $days, string $time): string
{
    $d = new DateTime('today', new DateTimeZone('Europe/London'));
    $d->modify("+{$days} days");
    [$h, $m] = explode(':', $time);
    $d->setTime((int) $h, (int) $m);
    $d->setTimezone(new DateTimeZone('UTC'));
    return $d->format('Y-m-d H:i:s');
}

// A time in the past, e.g. ago('2 hours') for message timestamps.
function ago(string $amount): string
{
    return gmdate('Y-m-d H:i:s', strtotime("-{$amount}"));
}

$db->beginTransaction();

// ---- 3. Users: 8 staff in 5 departments ---------------------------------------
$users = [
    // id, name, email, department, interests
    [1, 'Sarah K',  'sarah.k@ajbell.co.uk',  'Finance',           'Books,Sport and fitness'],
    [2, 'Tom R',    'tom.r@ajbell.co.uk',    'IT',                'Sport and fitness,Tech'],
    [3, 'Priya A',  'priya.a@ajbell.co.uk',  'Compliance',        'Sport and fitness,Music'],
    [4, 'James M',  'james.m@ajbell.co.uk',  'Customer Services', 'Games,Sport and fitness'],
    [5, 'Aisha B',  'aisha.b@ajbell.co.uk',  'IT',                'Tech,Games'],
    [6, 'Daniel O', 'daniel.o@ajbell.co.uk', 'Marketing',         'Music,Food'],
    [7, 'Grace L',  'grace.l@ajbell.co.uk',  'Finance',           'Books,Food'],
    [8, 'Omar H',   'omar.h@ajbell.co.uk',   'Customer Services', 'Games,Tech'],
];
$stmt = $db->prepare('INSERT INTO users (id, name, email, department, interests, created_at) VALUES (?, ?, ?, ?, ?, ?)');
foreach ($users as $u) {
    $stmt->execute([...$u, ago('60 days')]);
}

// ---- 4. Clubs: 6 clubs (leader_id = the user who leads it) ----------------------
$clubs = [
    // id, name, description, tags, leader_id
    [1, 'Climbing Club',      'Bouldering after work, all levels welcome. Shoes can be borrowed on your first visit.', 'Sport and fitness,Beginners welcome', 2],
    [2, 'Board Game Lunches', 'Quick games over lunch in the 4th-floor kitchen every Wednesday.',                     'Games',                               4],
    [3, 'Book Club',          'One book a month. Chat online and meet in person on the last Friday.',                 'Books',                               7],
    [4, 'Run Club',           '5k loops by the quays on Tuesday lunchtimes. Walkers welcome too.',                    'Sport and fitness',                   3],
    [5, 'Coding Dojo',        'Practise katas in pairs. Any language, any level, non-developers welcome.',            'Tech',                                5],
    [6, 'Choir',              'Sing pop and classics together. No auditions, no experience needed.',                  'Music',                               6],
];
$stmt = $db->prepare('INSERT INTO clubs (id, name, description, tags, leader_id, created_at) VALUES (?, ?, ?, ?, ?, ?)');
foreach ($clubs as $c) {
    $stmt->execute([...$c, ago('45 days')]);
}

// ---- 5. Memberships (every leader is also a member) -----------------------------
// Sarah (1) is deliberately NOT in Climbing Club, so the demo can show the visitor view.
$memberships = [
    // user_id, club_id
    [2, 1], [3, 1], [4, 1], [5, 1],   // Climbing Club   (leader Tom)
    [4, 2], [1, 2], [5, 2], [8, 2],   // Board Games     (leader James)
    [7, 3], [6, 3],                   // Book Club       (leader Grace)
    [3, 4], [2, 4], [6, 4],           // Run Club        (leader Priya)
    [5, 5], [8, 5],                   // Coding Dojo     (leader Aisha)
    [6, 6], [3, 6], [7, 6],           // Choir           (leader Daniel)
];
$stmt = $db->prepare('INSERT INTO memberships (user_id, club_id, joined_at) VALUES (?, ?, ?)');
foreach ($memberships as $m) {
    $stmt->execute([...$m, ago('30 days')]);
}

// ---- 6. Events: 4 future events -------------------------------------------------
$events = [
    // id, club_id, title, starts_at, location, capacity (null = no limit), created_by
    [1, 1, "Beginners' bouldering",      inDays(2, '18:00'),  'Climbing centre, 10 min walk', 12,   2],
    [2, 1, 'Christmas climb and dinner', inDays(16, '18:00'), 'Climbing centre, then pizza',  null, 2],
    [3, 2, 'Lunchtime games',            inDays(1, '12:30'),  'Kitchen, 4th floor',           8,    4],
    [4, 6, 'Christmas songs rehearsal',  inDays(6, '17:30'),  'Meeting room 2',               null, 6],
];
$stmt = $db->prepare('INSERT INTO events (id, club_id, title, starts_at, location, capacity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)');
foreach ($events as $e) {
    $stmt->execute($e);
}

// ---- 7. Attendance (RSVPs) -------------------------------------------------------
$attendance = [
    // user_id, event_id
    [2, 1], [3, 1], [4, 1],   // Beginners' bouldering
    [4, 3], [1, 3],           // Lunchtime games
    [6, 4], [3, 4],           // Choir rehearsal
];
$stmt = $db->prepare('INSERT INTO attendance (user_id, event_id, registered_at) VALUES (?, ?, ?)');
foreach ($attendance as $a) {
    $stmt->execute([...$a, ago('1 day')]);
}

// ---- 8. Chat messages ------------------------------------------------------------
$messages = [
    // club_id, user_id, body, how long ago
    [1, 4, 'Great session last week, finally finished the purple route.', '2 days'],
    [1, 3, 'Has anyone got size 6 shoes I could borrow?',                 '1 day'],
    [1, 2, "Thursday's session is on. Bring water, chalk is provided!",   '2 hours'],
    [2, 4, 'Bringing Ticket to Ride this week.',                          '5 hours'],
    [6, 6, 'Lyrics sheets are in the shared drive.',                      '1 day'],
];
$stmt = $db->prepare('INSERT INTO messages (club_id, user_id, body, created_at) VALUES (?, ?, ?, ?)');
foreach ($messages as $msg) {
    $stmt->execute([$msg[0], $msg[1], $msg[2], ago($msg[3])]);
}

// ---- 9. Notifications ----------------------------------------------------------------
// Tom (leader) has already notified Climbing Club about the Christmas event.
$stmt = $db->prepare('INSERT INTO notifications (user_id, event_id, message, is_read, created_at) VALUES (?, ?, ?, ?, ?)');
foreach ([3, 4, 5] as $memberId) {
    $stmt->execute([$memberId, 2, 'Climbing Club: Christmas climb and dinner has been announced', 0, ago('3 hours')]);
}

$db->commit();

// ---- 10. Summary -----------------------------------------------------------------------
echo "clubhub.sqlite rebuilt from schema.sql\n\n";
foreach (['users', 'clubs', 'memberships', 'events', 'attendance', 'messages', 'notifications'] as $t) {
    echo str_pad($t, 15) . $db->query("SELECT COUNT(*) FROM $t")->fetchColumn() . " rows\n";
}
echo "\nDemo users: Sarah K (id 1, not in Climbing Club), Tom R (id 2, leads Climbing Club)\n";
