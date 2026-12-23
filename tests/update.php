<?php
if (PHP_SAPI !== 'cli') {
    exit;
}
define('MOODLE_INTERNAL',true);
require __DIR__.'/../classes/updater.php';
use local_connectattendance\updater;
$file = $argv[1];
$tag = 'v0.5.0-beta';
$asset = ['browser_download_url'=>'https://github.com/'.updater::REPO.'/releases/download/'.$tag.'/connectattendance.zip',
    'digest'=>'sha256:'.hash_file('sha256',$file)];
$release = updater::latest([['tag_name'=>$tag,'assets'=>[$asset]]]);
updater::verify($file,$release,2026122300);
foreach ([[$release,2026122306],[['hash'=>str_repeat('0',64)]+$release,2026122302]] as [$r,$installed]) {
    try {
        updater::verify($file,$r,$installed);
    } catch (RuntimeException $e) {
        continue;
    }
    throw new Exception('Unsafe upgrade accepted');
}
echo "Package checks passed\n";



