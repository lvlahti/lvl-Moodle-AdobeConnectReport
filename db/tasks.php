<?php
defined('MOODLE_INTERNAL') || die();
$tasks = [[
    'classname' => '\local_connectattendance\task\check_updates',
    'blocking' => 0, 'minute'=>'R', 'hour'=>'4', 'day'=>'*', 'month'=>'*', 'dayofweek'=>'*',
]];
