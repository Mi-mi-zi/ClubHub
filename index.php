<?php

require_once('Models/ClubDataSet.php');
require_once('Models/EventsData.php');

$view = new stdClass();
$view->pageTitle = 'ClubHub';
$view->activePage = 'discover';

$clubDataSet = new ClubDataSet();
$eventsData = new EventsData();
