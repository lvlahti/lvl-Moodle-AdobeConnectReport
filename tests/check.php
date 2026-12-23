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
// Minutes from 08:10. Teaching resumes at 09:10 after a 15-minute break.
$lesson = fn($events,$end=105,$breaks=[[45,60]])=>calculator::evaluate($events,0,$end,[80,50,10],$breaks);
foreach ([[[0,105]],[[0,45],[60,105]],[[0,50],[55,105]]] as $connections) {
    $x = $lesson($connections);
    check($x['duration']===90 && $x['seconds']===90 && $x['percent']==100 && !$x['count'] && !$x['gap']);
}
$x = $lesson([[0,45],[65,105]]);
check($x['seconds']===85 && $x['gap']===5 && $x['count']===1);
check($lesson([[45,60]])['status']===3);
check($lesson([[48,105]])['late']===45);
check($lesson([[0,59]])['early']===45);
check($lesson([[0,55]],55)['duration']===45);
check($lesson([[0,105]],105,[[20,30],[45,60]])['seconds']===80);
try {
    calculator::validate_breaks([[10,20],[19,30]],0,105);
    check(false);
} catch (InvalidArgumentException $e) {
    echo "Break checks passed\n";
}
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
