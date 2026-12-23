<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
define('MOODLE_INTERNAL',true);
require __DIR__.'/../classes/calculator.php';
require __DIR__.'/../classes/source.php';
use local_connectattendance\calculator;
use local_connectattendance\source;
function check($ok) {
    if (!$ok) {
        throw new Exception('Unexpected attendance result');
    }
}
$start = strtotime('2026-01-01T09:00:00Z');
$now = $start+600;
$s = ['a'=>$start,'b'=>null,'sco'=>12,'n'=>1];
$r = simplexml_load_string('<row sco-id="12"><login>Alex</login><date-created>2026-01-01T09:02:00Z</date-created><status>in-progress</status></row>');
$events = source::parse([$r],$s,$now);
$calc = fn($e,$end=600)=>calculator::evaluate($e,$start,$start+$end,[80,50,10]);
$x = $calc($events['alex']);
check($x['seconds']===480 && $x['status']===0 && $x['late']===120);
check($calc([])['status']===3);
check($calc($events['alex'],3600)['status']===2);
$x = $calc([[$start+51,$now+60],[$start-10,$start+40],[$start+30,$start+50]]);
check($x['gap']===1 && $x['count']===1 && $x['seconds']===599 && !$x['late'] && !$x['early']);
foreach ([59=>3,60=>2,299=>2,300=>1,479=>1,480=>0] as $sec=>$expected) {
    check($calc([[$start,$start+$sec]])['status']===$expected);
}
try {
    source::parse([],$s,$now);
    check(false);
} catch (RuntimeException $e) {
    echo "Attendance tests passed\n";
}
