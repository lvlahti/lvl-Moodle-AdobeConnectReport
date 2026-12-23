<?php
use local_connectattendance\source;
use local_connectattendance\calculator;

require_once('../../config.php');
require_once($CFG->dirroot.'/mod/adobeconnect/locallib.php');
require_once($CFG->dirroot.'/mod/adobeconnect/connect_class.php');
require_once($CFG->dirroot.'/mod/adobeconnect/connect_class_dom.php');
require_once(__DIR__.'/output.php');

$id = required_param('id', PARAM_INT);
$cm = get_coursemodule_from_id('adobeconnect', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, true, $cm);
$ctx = context_module::instance($id);
$cm = get_fast_modinfo($course)->get_cm($id);
require_capability('local/connectattendance:view', $ctx);
$can = fn($name) => has_capability('local/connectattendance:'.$name,$ctx);
$key = optional_param('session','',PARAM_ALPHANUM);
$uid = optional_param('student',0,PARAM_INT);
$state = optional_param('state','',PARAM_ALPHA);
$showall = optional_param('showall',0,PARAM_BOOL);
$order = optional_param('order','new',PARAM_ALPHA);
$official = optional_param('official','',PARAM_ALPHA);
$refresh = optional_param('refresh',0,PARAM_BOOL);
$export = optional_param('xlsx',0,PARAM_BOOL);
$save = optional_param('save',0,PARAM_BOOL);
$filter = optional_param('status',-1,PARAM_INT);
$search = trim(optional_param('q','',PARAM_TEXT));
$sort = optional_param('sort','name',PARAM_ALPHA);
$datefields = [];
foreach (['from','to'] as $prefix) {
    foreach (['year','month','day'] as $part) {
        $datefields[$prefix.$part] = optional_param($prefix.$part,0,PARAM_INT);
    }
}
$dateerror = '';
try {
    $from = \local_connectattendance\persian_date::bound($datefields['fromyear'],$datefields['frommonth'],$datefields['fromday'],false);
    $to = \local_connectattendance\persian_date::bound($datefields['toyear'],$datefields['tomonth'],$datefields['today'],true);
    if ($from && $to && $from > $to) {
        $dateerror = 'تاریخ شروع نباید بعد از تاریخ پایان باشد.';
    }
} catch (InvalidArgumentException $e) {
    $dateerror = 'تاریخ شمسی معتبر نیست. سال را انتخاب کنید و روز و ماه را بررسی کنید.';
}
if ($uid) {
    require_capability('local/connectattendance:individual',$ctx);
}
foreach (['refresh'=>$refresh,'edit'=>$save,'export'=>$export] as $cap=>$requested) {
    if ($requested) {
        require_capability('local/connectattendance:'.$cap,$ctx);
        require_sesskey();
    }
}
$base = '/local/connectattendance/index.php';
$args = ['id'=>$id,'session'=>$key,'student'=>$uid] + compact('state','sort','showall','order','official') + $datefields + ['q'=>$search,'status'=>$filter];
$url = fn($extra=[]) => new moodle_url($base,$extra+$args);
$PAGE->set_url($url());
$PAGE->set_context($ctx);
$PAGE->set_title('گزارش حضور و غیاب');
$PAGE->set_heading($course->fullname);
$cfg = get_config('local_connectattendance');
$participantlimit = max(0,(int)($cfg->participantlimit ?? 5));
$limits = [(int)($cfg->full??80),(int)($cfg->partial??50),(int)($cfg->low??10)];
$now = time();
$tz = new DateTimeZone('Asia/Tehran');
$clock = fn($t) => $t ? (new DateTimeImmutable('@'.$t))->setTimezone($tz)->format('H:i:s') : '—';
$jalali = new IntlDateFormatter('fa_IR@calendar=persian',0,0,$tz,IntlDateFormatter::TRADITIONAL,'EEEE d MMMM yyyy');
$date = fn($t) => $jalali->format($t);
$api = new source($refresh,$now);
$users = get_enrolled_users($ctx,'',0,'u.id,u.firstname,u.lastname,u.username,u.email','u.lastname,u.firstname',0,0,true);
$eligible = (new core_availability\info_module($cm))->filter_user_list($users);
$teachers = [];
foreach (['editingteacher','teacher'] as $type) {
    foreach (get_archetype_roles($type) as $role) {
        $teachers += get_role_users($role->id,$ctx,true,'u.id','u.id');
    }
}
$roles = array_keys(get_archetype_roles('student'));
$students = [];
foreach ($roles as $role) {
    $students += get_role_users($role,$ctx,true,'u.id','u.id');
}
$users = array_intersect_key($users,$teachers) + array_intersect_key($eligible,$students);
$allowed = groups_get_activity_allowed_groups($cm);
$restricted = groups_get_activity_groupmode($cm) == SEPARATEGROUPS && !has_capability('moodle/site:accessallgroups',$ctx);
$names = $logins = $groups = $sessions = $people = $errors = $rows = $missing = [];
foreach ($users as $u) {
    $g = groups_get_user_groups($course->id,$u->id,true);
    $groupids = $g[$cm->groupingid] ?? [];
    if ($restricted) {
        $groupids = array_intersect($groupids,array_keys($allowed));
    }
    $shared = isset($teachers[$u->id]) && !$restricted && empty($g[0]);
    if (!$shared && (($restricted || $cm->groupingid) && !$groupids || !isset($eligible[$u->id]))) {
        continue;
    }
    $u->kind = isset($teachers[$u->id]) ? 'معلم' : 'دانش‌آموز';
    $u->shared = $shared;
    $groups[$u->id] = $groupids;
    $names[$u->id] = $u->kind.' · '.$u->lastname.'، '.$u->firstname.' ('.$u->username.')';
    $logins[$u->id] = mb_strtolower(trim(set_username($u->username,$u->email)));
}
$duplicates = array_count_values($logins);
$rooms = $DB->get_records('adobeconnect_meeting_groups',['instanceid'=>$cm->instance]);
foreach ($rooms as $room) {
    $gid = (int)$room->groupid;
    if ($gid && ($restricted || $cm->groupingid) && !isset($allowed[$gid])) {
        continue;
    }
    $members = array_keys(array_filter($groups, fn($ids,$i)=>!$gid || in_array($gid,$ids) || $users[$i]->shared, ARRAY_FILTER_USE_BOTH));
    foreach ($members as $member) {
        $people[$member] = $names[$member];
    }
    if ($uid && !in_array($uid,$members)) {
        continue;
    }
    try {
        // Only a completed-only listing can reuse an older snapshot without missing newly opened rooms.
        $list = $api->sessions((int)$room->meetingscoid, ($state==='done' && !$key && !$uid) ? 60*($cfg->minutes??15) : 0);
        foreach ($list as $k=>$s) {
            $sessions[$k] = $s + ['members'=>$members,'room'=>$gid ? groups_get_group_name($gid) : $cm->name];
        }
    } catch (Throwable $e) {
        $errors[] = 'دریافت فهرست جلسات از ادوبی ناموفق بود. اتصال و دسترسی گزارش را بررسی کنید.';
    }
}
uasort($sessions,fn($x,$y)=>$y['a']<=>$x['a']);
$windows = $DB->get_records('local_connectattendance',['cmid'=>$id]);
$hours = array_column($windows,'id','sessionkey');
if ($save && isset($sessions[$key]) && data_submitted()) {
    $s = $sessions[$key];
    $day = (new DateTimeImmutable('@'.$s['a']))->setTimezone($tz);
    $read = function($value) use ($day) {
        if (!preg_match('/^([01]\\d|2[0-3]):([0-5]\\d)(?::([0-5]\\d))?$/D',$value,$m)) {
            throw new invalid_parameter_exception('ساعت نامعتبر');
        }
        return $day->setTime($m[1],$m[2],$m[3]??0)->getTimestamp();
    };
    $a = $read(required_param('start', PARAM_RAW_TRIMMED));
    $b = $read(required_param('end', PARAM_RAW_TRIMMED));
    $pauses = optional_param_array('pause',[],PARAM_RAW_TRIMMED);
    $resumes = optional_param_array('resume',[],PARAM_RAW_TRIMMED);
    $breaks = [];
    try {
        foreach (array_keys($pauses + $resumes) as $i) {
            $p = $pauses[$i] ?? '';
            $r = $resumes[$i] ?? '';
            if ($p === '' && $r === '') {
                continue;
            }
            if ($p === '' || $r === '') {
                throw new InvalidArgumentException();
            }
            $breaks[] = [$read($p),$read($r)];
        }
        $breaks = calculator::validate_breaks($breaks,$a,$b);
    } catch (InvalidArgumentException | invalid_parameter_exception $e) {
        $breaks = null;
    }
    if ($breaks === null) {
        $errors[] = 'شروع و پایان هر زنگ تفریح را داخل ساعت رسمی، به ترتیب و بدون هم‌پوشانی ثبت کنید. تغییرات ذخیره نشد.';
    } else if ($b <= $a || $b <= $s['a'] || ($s['b'] && $a >= $s['b'])) {
        $errors[] = 'پایان باید بعد از شروع باشد و بازه با جلسه هم‌پوشانی داشته باشد.';
    } else {
        $record = (object)['cmid'=>$id,'sessionkey'=>$key,'timestart'=>$a,'timeend'=>$b];
        $record->breaktimes = json_encode($breaks);
        $record->roomscoid = $s['sco'];
        if (isset($hours[$key])) {
            $record->id = $hours[$key];
            $DB->update_record('local_connectattendance',$record);
        } else {
            $DB->insert_record('local_connectattendance',$record);
        }
        $api->close();
        redirect($url());
    }
}
$visible = [];
if (!$key && !$uid && $order==='old') {
    $sessions = array_reverse($sessions,true);
}
foreach ($sessions as $k=>$s) {
    if (!$key && !$uid && ((!$showall && $s['b'] && $participantlimit && $s['n'] <= $participantlimit) ||
            ($official==='yes' && !isset($hours[$k])) || ($official==='no' && isset($hours[$k])))) {
        continue;
    }
    $day = \local_connectattendance\persian_date::key($s['a']);
    if ($key ? $key !== $k : ($dateerror || ($from && $day<$from) || ($to && $day>$to) ||
            ($state==='live' && $s['b']) || ($state==='done' && !$s['b']))) {
        continue;
    }
    $visible[$k] = $s;
    if (!$uid && !$key) {
        continue;
    }
    $w = $windows[$hours[$k]??0] ?? null;
    if (!$w) {
        $missing[$k] = 'ساعت رسمی وارد نشده است. برای محاسبه، ساعت جلسه را ثبت کنید.';
        continue;
    }
    $start = (int)$w->timestart;
    $end = $s['b'] ? (int)$w->timeend : min($now,(int)$w->timeend);
    if ($end <= $start) {
        $missing[$k] = 'هنوز زمان رسمی کلاس شروع نشده است.';
        continue;
    }
    try {
        $events = $api->events($k,$s,DAYSECS*($cfg->days??30));
        if ($s['b'] && !array_intersect_key($events,$duplicates)) {
            throw new RuntimeException();
        }
        foreach ($uid ? [$uid] : $s['members'] as $i) {
            $user = $users[$i];
            $login = $logins[$i];
            if (!$login || $duplicates[$login]>1) {
                $errors[] = $names[$i].' — شناسه ورود مبهم است. نیاز به بررسی دارد.';
                continue;
            }
            $r = calculator::evaluate($events[$login]??[],$start,$end,$limits,json_decode($w->breaktimes ?? '[]',true));
            if (($filter>=0 && $filter!==$r['status']) || ($search!=='' && mb_stripos($names[$i],$search)===false)) {
                continue;
            }
            $rows[] = $r + compact('user','s','start','end','k');
        }
    } catch (InvalidArgumentException $e) {
        $missing[$k] = 'حد نصاب‌ها را در تنظیمات اصلاح کنید.';
    } catch (Throwable $e) {
        $missing[$k] = 'داده‌های حضور کامل نیست یا شناسه‌ها تطبیق ندارند. بازخوانی کنید. غیبت محاسبه نشد.';
    }
}
$api->close();
if (in_array($sort,['percent','late','early','seconds'])) {
    usort($rows,fn($x,$y)=>(($y['user']->kind==='معلم')<=>($x['user']->kind==='معلم')) ?: ($y[$sort]<=>$x[$sort]));
} else if (!$uid) {
    $collator = new Collator('fa_IR');
    usort($rows, function($x,$y) use ($collator) {
        $a = $x['user'];
        $b = $y['user'];
        if ($a->kind==='معلم' || $b->kind==='معلم') {
            return ($b->kind==='معلم')<=>($a->kind==='معلم');
        }
        return $collator->compare($a->lastname.' '.$a->firstname,$b->lastname.' '.$b->firstname);
    });
}
require(__DIR__.'/view.php');
