<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
define('MOODLE_INTERNAL',true);
require __DIR__.'/../classes/persian_date.php';
use local_connectattendance\persian_date as dates;
foreach ([[1403,12,0,true,14031230],[1404,12,0,true,14041229],[1405,9,26,false,14050926],
    [1405,9,0,true,14050930],[1405,0,0,false,14050101],[0,0,0,true,0]] as [$y,$m,$d,$end,$expected]) {
    if (dates::bound($y,$m,$d,$end)!==$expected) {
        throw new Exception('Wrong range');
    }
}
if (dates::key(strtotime('2025-03-20T20:29:59Z'))!==14031230 ||
        dates::key(strtotime('2025-03-20T20:30:00Z'))!==14040101) {
    throw new Exception('Tehran date boundary');
}
try {
    dates::bound(1404,12,30,false);
    throw new Exception('Invalid day accepted');
} catch (InvalidArgumentException $e) {
    echo "Persian dates passed\n";
}
