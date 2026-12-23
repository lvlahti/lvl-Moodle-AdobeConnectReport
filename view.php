<?php
defined('MOODLE_INTERNAL') || die();
$labels = ['حضور کامل','حضور ناقص','حضور کم','غایب'];
$palette = ['BBF7D0','FED7AA','FECACA','991B1B'];
$head = ['جلسه','کلاس','نام کاربری','نام','نام خانوادگی','شروع رسمی','پایان محاسبه','مدت مبنا','اولین ورود مؤثر','آخرین خروج مؤثر','تأخیر','تعجیل','تعداد قطعی','زمان قطعی','حضور مفید','درصد','وضعیت پذیرش'];
$body = $details = $colors = $extra = [];
array_splice($head,2,0,['نقش']);
array_splice($head,8,0,['زنگ تفریح']);
$breaklabel = fn($items)=>implode('، ',array_map(fn($pair)=>$clock($pair[0]).' تا '.$clock($pair[1]),$items)) ?: '—';
$counts = ['معلم'=>array_fill(0,4,0),'دانش‌آموز'=>array_fill(0,4,0)];
$title = fn($s) => $date($s['a']).' · '.$clock($s['a']).(!$s['b']?' · زنده':'');
foreach ($rows as $r) {
    $u = $r['user'];
    $s = $r['s'];
    $j = $r['status'];
    $counts[$u->kind][$j]++;
    $status = $labels[$j].(!$s['b']?' تا این لحظه':'');
    $colors[] = $palette[$j];
    $line = [$title($s),$s['room'],$u->username,$u->firstname,$u->lastname,$clock($r['start']),$clock($r['end']),
        $breaklabel($r['breaks']),lca_duration($r['duration']),$clock($r['first']),$clock($r['last']),
        lca_duration($r['late']),lca_duration(!$s['b'] && $r['end']===$now ? null : $r['early']),
        $r['count'],lca_duration($r['gap']),lca_duration($r['seconds']),round($r['percent'],2),$status];
    array_splice($line,2,0,[$u->kind]);
    $body[] = $line;
    $info = '';
    foreach ($r['events'] as [$a,$b,$open]) {
        $exit = $open ? 'آنلاین' : $clock($b);
        $details[] = [$title($s),$u->username,$clock($a),$exit,lca_duration($b-$a)];
        $info .= '<div dir="ltr">'.$clock($a).' → '.$exit.'</div>';
    }
    $extra[] = $info ? '<details><summary>'.count($r['events']).' اتصال</summary>'.$info.'</details>' : '—';
}
$summary = [];
foreach ($counts as $kind=>$totals) {
    foreach ($labels as $i=>$label) {
        $summary[] = [$kind.' · '.$label,$totals[$i]];
    }
}
foreach ($missing as $k=>$message) {
    $summary[] = [$title($sessions[$k]),$message];
}
foreach ($errors as $message) {
    $summary[] = ['هشدار',$message];
}
if ($export && ($key || $uid)) {
    lca_export([['حضور',$head,$body],['اتصال‌ها',['تاریخ','نام کاربری','ورود','خروج','مدت خام'],$details],
        ['خلاصه',['وضعیت در نتایج فیلترشده','تعداد یا توضیح'],$summary]],$colors);
}
echo $OUTPUT->header();
if ($key && isset($sessions[$key]) && !$sessions[$key]['b'] && !$save) {
    $target = json_encode($url()->out(false), JSON_HEX_TAG | JSON_HEX_AMP);
    $PAGE->requires->js_init_code("var dirty=false;document.querySelectorAll('.lca-fields').forEach(function(f){
        f.addEventListener('input',function(){dirty=true;});});
        setTimeout(function(){if(!dirty && !document.querySelector('.lca details[open]')) location.replace($target);},60000);");
}
echo '<section dir="rtl" class="lca"><h2>گزارش حضور و غیاب · '.s($cm->name).'</h2>';
$link = fn($href,$text)=>html_writer::link($href,$text,['class'=>'btn btn-outline-primary m-1']);
echo $link(new moodle_url($base,['id'=>$id]),'همه جلسه‌ها');
echo $link(new moodle_url($base,['id'=>$id,'state'=>'live']),'در حال برگزاری');
echo $link(new moodle_url($base,['id'=>$id,'state'=>'done']),'پایان‌یافته');
if ($can('refresh')) {
    echo $link($url(['refresh'=>1,'sesskey'=>sesskey()]),'بازخوانی از ادوبی');
}
echo '<p>زمان تهران · '.$date($now).' · '.$clock($now).' | فقط حضور آنلاین</p>';
echo '<form method="get" class="lca-fields"><input type="hidden" name="id" value="'.$id.'">';
if ($key) {
    echo '<input type="hidden" name="session" value="'.s($key).'">';
}
$select = function($field,$label,$options,$value) {
    echo '<label>'.$label.html_writer::select($options,$field,$value,false,['class'=>'form-select']).'</label>';
};
if ($can('individual')) {
    $select('student','گزارش فردی',[0=>'همه افراد']+$people,$uid);
}
if (!$key) {
    $select('state','جلسه',[''=>'همه','live'=>'در حال برگزاری','done'=>'پایان‌یافته'],$state);
    echo \local_connectattendance\persian_date::picker('from','از تاریخ شمسی',$datefields,$now);
    echo \local_connectattendance\persian_date::picker('to','تا تاریخ شمسی',$datefields,$now);
}
if ($key || $uid) {
    $select('status','وضعیت',[-1=>'همه']+$labels,$filter);
    $select('sort','مرتب‌سازی',['name'=>$uid?'تازه‌ترین':'نام خانوادگی','percent'=>'درصد','seconds'=>'حضور مفید',
        'late'=>'تأخیر','early'=>'تعجیل','gap'=>'قطعی'],$sort);
    echo '<label>جستجو<input name="q" value="'.s($search).'"></label>';
}
echo '<button class="btn btn-primary">اعمال فیلتر</button></form>';
foreach ($errors as $message) {
    echo $OUTPUT->notification(s($message),'warning');
}
if (!$key && $dateerror) {
    echo $OUTPUT->notification($dateerror,'warning');
} else if (!$visible) {
    echo '<p>جلسه‌ای پیدا نشد. فیلترها و دسترسی گروه را بررسی کنید.</p>';
}
$sessionurl = fn($k)=>new moodle_url($base,['id'=>$id,'session'=>$k,'student'=>$uid]);
if (!$key && !$uid) {
    $table = new html_table();
    $table->head = ['تاریخ جلسه','کلاس','ساعت شروع','ساعت پایان','شرکت‌کننده','ساعت رسمی','گزارش'];
    foreach ($visible as $k=>$s) {
        $w = $windows[$hours[$k]??0]??null;
        $table->data[] = [$date($s['a']),s($s['room']),$clock($s['a']),$s['b']?$clock($s['b']):'🟢 در حال برگزاری',$s['n'],
            $w ? $clock($w->timestart).' تا '.$clock($w->timeend) : 'ثبت نشده',
            $link($sessionurl($k),$w?'مشاهده':'تعیین ساعت')];
    }
    echo html_writer::table($table);
} else {
    if ($key && isset($sessions[$key])) {
        $s = $sessions[$key];
        $w = $windows[$hours[$key]??0]??null;
        echo '<h4>'.$title($s).' تا '.($s['b']?$clock($s['b']):'اکنون').'</h4>';
        $savedbreaks = json_decode($w->breaktimes ?? '[]',true);
        if ($savedbreaks) {
            $net = $w->timeend-$w->timestart-array_sum(array_map(fn($pair)=>$pair[1]-$pair[0],$savedbreaks));
            echo '<p>زنگ تفریح · '.$breaklabel($savedbreaks).' | کل زمان آموزشی · '.lca_duration($net).'</p>';
        }
        if ($can('edit')) {
            echo '<form class="lca-fields" method="post" action="'.$url()->out().'">
                <input type="hidden" name="sesskey" value="'.sesskey().'">
                <label>شروع رسمی<input required type="time" step="1" name="start" value="'.$clock($w->timestart??$s['a']).'"></label>
                <label>پایان رسمی<input required type="time" step="1" name="end" value="'.$clock($w->timeend??$s['b']??($s['a']+3600)).'"></label>
                <div id="lca-breaks">';
            foreach ($savedbreaks ?: [[null,null]] as [$p,$r]) {
                echo '<div class="lca-break">
                    <label>شروع تفریح (اختیاری)<input type="time" name="pause[]" step="1" value="'.($p?$clock($p):'').'"></label>
                    <label>پایان تفریح<input type="time" name="resume[]" step="1" value="'.($r?$clock($r):'').'"></label>
                    <button type="button" class="btn btn-link">حذف تفریح</button></div>';
            }
            echo '</div><button type="button" class="btn btn-outline-primary" id="lca-add">افزودن زنگ تفریح</button>
                <button class="btn btn-primary" name="save" value="1">ثبت ساعت و محاسبه</button></form>';
            $PAGE->requires->js_init_code("var box=document.getElementById('lca-breaks');
                var template=box.firstElementChild.cloneNode(true);
                template.querySelectorAll('input').forEach(function(input){input.removeAttribute('value');});
                document.getElementById('lca-add').onclick=function(){
                    box.appendChild(template.cloneNode(true));
                    box.lastElementChild.querySelector('input').focus();
                };
                box.onclick=function(e){
                    if(e.target.tagName==='BUTTON'){
                        e.target.parentNode.remove();
                        box.dispatchEvent(new Event('input',{bubbles:true}));
                    }
                };");
        }
    }
    foreach ($missing as $k=>$message) {
        echo '<div class="alert alert-warning">'.$link($sessionurl($k),$title($sessions[$k])).s($message).'</div>';
    }
    if ($body) {
        echo '<div class="lca-fields">';
        foreach ($counts as $kind=>$totals) {
            if (!array_sum($totals)) {
                continue;
            }
            echo '<div>'.$kind.' ';
            foreach ($labels as $i=>$label) {
                echo $link($url(['status'=>$i]),$label.' · '.$totals[$i]);
            }
            echo '</div>';
        }
        if ($can('export')) {
            echo $link($url(['xlsx'=>1,'sesskey'=>sesskey()]),'دریافت اکسل');
        }
        echo '</div><div class="table-responsive"><table class="table"><thead><tr>';
        foreach (array_merge($head,['ریز ورود و خروج']) as $h) {
            echo '<th>'.$h.'</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($body as $i=>$line) {
            $status = array_pop($line);
            echo '<tr>';
            foreach ($line as $value) {
                echo '<td>'.s((string)$value).'</td>';
            }
            echo '<td><strong style="background:#'.$colors[$i].';color:'.($colors[$i]==='991B1B'?'white':'#172132').'">'.
                $status.'</strong></td><td>'.$extra[$i].'</td></tr>';
        }
        echo '</tbody></table></div>';
    } else if (!$missing) {
        echo '<p>ردیفی مطابق فیلترها و گروه کلاس پیدا نشد.</p>';
    }
}
echo '</section>';
echo $OUTPUT->footer();
