<?php
/**
 * controller for the My events page
 * lists upcoming events, a month calendar, and "add to calendar" links
 */

session_start();
require_once('current_user.php');
require_once('Models/EventsDataSet.php');
require_once('Models/UserDataSet.php');

$view = new stdClass();
$view->pageTitle = 'My events';
$view->activePage = 'events';



$userDataSet = new UserDataSet();
$eventsDataSet = new EventsDataSet();

// attendance buttons
if (isset($_POST['attendEvent'])) {
    $eventsDataSet->rsvp((int) $_POST['eventId'], $currentUserId);
}

// cancels attendance, removes RSVP
if (isset($_POST['cancelAttendance'])) {
    $eventsDataSet->cancelRsvp((int) $_POST['eventId'], $currentUserId);
}

// reloads the page after each button
// refreshing doesnt resubmit the form
if (isset($_POST['attendEvent']) || isset($_POST['cancelAttendance'])) {
    // reload, keeping the same filter and month
    header('Location: events.php?' . http_build_query([
            'filter' => $_POST['filter'] ?? 'all',
            'month'  => $_POST['month'] ?? '',
        ]));
    exit;
}

// users details for the profile in the header
$view->user = $userDataSet->fetchUser($currentUserId);

// ---- events list ----
// events shown according to UK time
$london = new DateTimeZone('Europe/London');

// user can see ALL upcoming events
$events = $eventsDataSet->fetchUpcomingEventsForUser($currentUserId);

// go through each event and add the extra bits needed for the page
foreach ($events as &$event) {
    // stored in UTC, converted to and shown in UK time
    $start = new DateTime($event['starts_at'], new DateTimeZone('UTC'));
    $start->setTimezone($london);

    $event['date']        = $start->format('Y-m-d'); // 2026 - 12 - 06
    $event['month_short'] = strtoupper($start->format('M'));  // DEC
    $event['day']         = $start->format('j');               // 6
    $event['weekday']     = strtoupper($start->format('D'));   // SUN
    $event['time']        = $start->format('H:i');             // 18:30

    $event['is_going']  = (int) $event['is_going'] > 0;
    $event['is_member'] = (int) $event['is_member'] > 0;
    $event['is_leader'] = (int) $event['is_leader'] > 0;

    // full when capacity limit is reached (null = unlimited)
    $event['is_full']   = $event['capacity'] !== null && (int) $event['going'] >= (int) $event['capacity'];


// -------- add to teams link --------

    // teams calendar link with details prefilled
    // clone copies the time so original isn't touched because modify changed the object its called on
    $end = (clone $start)->modify('+2 hour'); //assume events last a couple hours
    $event['teams_url'] = 'https://teams.microsoft.com/l/meeting/new?' .
        // read by teams as details for the form
        http_build_query([
            'subject' => $event['club_name'] . ': ' . $event['title'],
            'startTime' => $start->format('c'),
            'endTime' => $end->format('c'),
            'content' => 'Location: ' . $event['location'],
        ]);
}
unset($event);

// ------- tabs All / Going / My Clubs ----------
// number shown on each tab
$view->counts = [
    'all'     => count($events),
    'going'   => count(array_filter($events, fn($e) => $e['is_going'])),
    'myclubs' => count(array_filter($events, fn($e) => $e['is_member'])),
];

// which tab is selected (only allow known values)
$view->filter = in_array($_GET['filter'] ?? '', ['all', 'going', 'myclubs']) ? $_GET['filter'] : 'all';

// keeps events for selected tab
if ($view->filter === 'going') {
    $view->events = array_values(array_filter($events, fn($e) => $e['is_going']));
} elseif ($view->filter === 'myclubs') {
    $view->events = array_values(array_filter($events, fn($e) => $e['is_member']));
} else {
    $view->events = $events;
}

// the first event card of each day gets an id, so calendar days can jump to it
$seenDates = [];
foreach ($view->events as &$event) {
    $event['anchor'] = in_array($event['date'], $seenDates) ? '' : 'day-' . $event['date'];
    $seenDates[] = $event['date'];
}
unset($event);

// -------------- month calendar -------------

// highlights todays time
$today = new DateTime('today', $london);

// which month to show
$monthParam = $_GET['month'] ?? '';
if (!preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
    $monthParam = $today->format('Y-m');
}
$firstOfMonth = new DateTime($monthParam . '-01', $london);

// month name and < > arrows to view other months
$view->month      = $firstOfMonth->format('Y-m');
$view->monthLabel = $firstOfMonth->format('F Y');
$view->prevMonth  = (clone $firstOfMonth)->modify('-1 month')->format('Y-m');
$view->nextMonth  = (clone $firstOfMonth)->modify('+1 month')->format('Y-m');

// which dates have events: 'going' beats 'event'
$eventDays = [];
foreach ($events as $event) {
    if ($event['is_going']) {
        $eventDays[$event['date']] = 'going';
    } elseif (!isset($eventDays[$event['date']])) {
        $eventDays[$event['date']] = 'event';
    }
}

// weeks= grid starts on monday and ends on sunday
$day = (clone $firstOfMonth)->modify('-' . ((int) $firstOfMonth->format('N') - 1) . ' days');
$lastOfMonth = (clone $firstOfMonth)->modify('last day of this month');
$end = (clone $lastOfMonth)->modify('+' . (7 - (int) $lastOfMonth->format('N')) . ' days');

// one entry per square in the calendar grid
$view->calendarDays = [];
while ($day <= $end) {
    $date = $day->format('Y-m-d');
    $view->calendarDays[] = [
        'day'      => $day->format('j'),
        'date'     => $date,
        'label'    => $day->format('l j F'),
        'inMonth'  => $day->format('Y-m') === $view->month,
        'isToday'  => $date === $today->format('Y-m-d'),
        'status'   => $eventDays[$date] ?? '',     // 'going', 'event' or ''
    ];
    $day->modify('+1 day');
}

require_once('Views/events.phtml');