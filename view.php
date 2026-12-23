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
    $extra[] = '<details><summary>جزئیات</summary><div>تعداد قطعی · '.$r['count'].'</div>'.
        '<div>اولین ورود مؤثر · '.$clock($r['first']).'</div><div>آخرین خروج مؤثر · '.$clock($r['last']).'</div>'.
        ($info ?: 'اتصالی ثبت نشده').'</details>';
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
    $times = array_map(fn($row)=>$row['s']['a'],$rows);
    foreach ($missing as $k=>$message) {
        $times[] = $sessions[$k]['a'];
    }
    $filename = lca_filename(format_string($course->fullname),format_string($cm->name),
        $times ?: array_column($visible,'a'),$date);
    $gapcolumn = array_search('زمان قطعی',$head,true);
    array_splice($head,$gapcolumn,1);
    foreach ($body as $i=>$line) {
        array_splice($body[$i],$gapcolumn,1);
    }
    lca_export([['حضور',$head,$body],['اتصال‌ها',['تاریخ','نام کاربری','ورود','خروج','مدت خام'],$details],
        ['خلاصه',['وضعیت در نتایج فیلترشده','تعداد یا توضیح'],$summary]],$colors,$filename);
}
$PAGE->requires->js(new moodle_url('/local/connectattendance/filters.js'));
echo $OUTPUT->header();
if ($key && isset($sessions[$key]) && !$sessions[$key]['b'] && !$save) {
    $target = json_encode($url()->out(false), JSON_HEX_TAG | JSON_HEX_AMP);
    $PAGE->requires->js_init_code("var dirty=false;document.querySelectorAll('.lca-fields').forEach(function(f){
        f.addEventListener('input',function(){dirty=true;});});
        setTimeout(function(){if(!dirty && !document.querySelector('.lca details[open]')) location.replace($target);},60000);");
}
echo '<section dir="rtl" class="lca"><h2>گزارش حضور و غیاب · '.s($cm->name).'</h2>';
$link = fn($href,$text)=>html_writer::link($href,$text,['class'=>'btn btn-outline-primary m-1']);
if ($key || $uid) {
    echo $link($url(['session'=>'','student'=>0,'status'=>-1,'q'=>'']),'بازگشت به فهرست جلسات');
}
if ($can('refresh')) {
    echo $link($url(['refresh'=>1,'sesskey'=>sesskey()]),'بازخوانی از ادوبی');
}
echo '<p>زمان تهران · '.$date($now).' · '.$clock($now).' | فقط حضور آنلاین</p>';
echo '<form method="get" id="lca-filter" class="lca-fields"><input type="hidden" name="id" value="'.$id.'">';
if ($key) {
    echo '<input type="hidden" name="session" value="'.s($key).'">';
    foreach ($datefields + compact('state','showall','order','official') as $name=>$value) {
        echo html_writer::empty_tag('input',['type'=>'hidden','name'=>$name,'value'=>$value]);
    }
}
$select = function($field,$label,$options,$value) {
    echo '<label>'.$label.html_writer::select($options,$field,$value,false,['class'=>'form-select']).'</label>';
};
if ($can('individual')) {
    $select('student','گزارش فردی',[0=>'همه افراد']+$people,$uid);
}
if (!$key) {
    if ($uid) {
        $select('state','جلسه',[''=>'همه','live'=>'در حال برگزاری','done'=>'پایان‌یافته'],$state);
    }
    echo \local_connectattendance\persian_date::picker('from','از تاریخ شمسی',$datefields,$now);
    echo \local_connectattendance\persian_date::picker('to','تا تاریخ شمسی',$datefields,$now);
}
if ($key || $uid) {
    $select('status','وضعیت',[-1=>'همه']+$labels,$filter);
    $select('sort','مرتب‌سازی',['name'=>$uid?'تازه‌ترین':'نام خانوادگی','percent'=>'درصد','seconds'=>'حضور مفید',
        'late'=>'تأخیر','early'=>'تعجیل'],$sort);
    echo '<label>جستجو<input name="q" value="'.s($search).'"></label>';
}
echo '<noscript><button>اعمال فیلتر</button></noscript></form>';
foreach ($errors as $message) {
    echo $OUTPUT->notification(s($message),'warning');
}
if (!$key && $dateerror) {
    echo $OUTPUT->notification($dateerror,'warning');
} else if (!$visible) {
    echo '<p>جلسه‌ای پیدا نشد. فیلترها و دسترسی گروه را بررسی کنید.</p>';
}
$sessionurl = fn($k)=>$url(['session'=>$k,'status'=>-1,'q'=>'']);
if (!$key && !$uid) {
    $table = new html_table();
    $column = function($label,$field,$choices,$value) {
        $current = $choices[$value] ?? reset($choices);
        $active = $current !== reset($choices) ? ' is-filtered' : '';
        return '<label class="lca-heading'.$active.'" title="'.s($current).'">'.$label.
            '<span aria-hidden="true">▾</span>'.
            html_writer::select($choices,$field,$value,false,['form'=>'lca-filter','class'=>'lca-column','aria-label'=>$label]).
            '</label>';
    };
    $limitlabel = str_replace(range(0,9),['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],(string)$participantlimit);
    $table->head = [
        $column('تاریخ جلسه','order',['new'=>'جدیدترین','old'=>'قدیمی‌ترین'],$order),
        $column('وضعیت','state',[''=>'همه','live'=>'در حال برگزاری','done'=>'پایان‌یافته'],$state),
        'ساعت شروع','ساعت پایان',
        $participantlimit ? $column('شرکت‌کننده','showall',[0=>'بیش از '.$limitlabel.' نفر',1=>'نمایش همه'],(int)$showall) : 'شرکت‌کننده',
        $column('ساعت رسمی','official',[''=>'همه','yes'=>'ثبت شده','no'=>'ثبت نشده'],$official),'گزارش'];
    foreach ($visible as $k=>$s) {
        $w = $windows[$hours[$k]??0]??null;
        $table->data[] = [$date($s['a']),$s['b']?'پایان‌یافته':'<span class="lca-live">در حال برگزاری</span>',
            $clock($s['a']),$s['b']?$clock($s['b']):'—',$s['n'],
            $w ? $clock($w->timestart).' تا '.$clock($w->timeend) : 'ثبت نشده',
            $link($sessionurl($k),$w?'مشاهده':'تعیین ساعت')];
    }
    echo html_writer::div(html_writer::table($table),'table-responsive');
} else {
    if ($key && isset($sessions[$key])) {
        $s = $sessions[$key];
        $w = $windows[$hours[$key]??0]??null;
        echo '<h4>'.$title($s).' تا '.($s['b']?$clock($s['b']):'اکنون').'</h4>';
        $savedbreaks = json_decode($w->breaktimes ?? '[]',true);
        if ($w) {
            $net = $w->timeend-$w->timestart-array_sum(array_map(fn($pair)=>$pair[1]-$pair[0],$savedbreaks));
            echo '<p>ساعت رسمی · '.$clock($w->timestart).' تا '.$clock($w->timeend).
                ' | زنگ تفریح · '.$breaklabel($savedbreaks).' | کل زمان آموزشی · '.lca_duration($net).'</p>';
        }
        if ($can('edit')) {
            $proposal = $w ? null : \local_connectattendance\schedule::suggest($s,$windows,$sessions,count($rooms)===1);
            $initial = $w ?? $proposal;
            if ($proposal) {
                $savedbreaks = json_decode($proposal->breaktimes ?? '[]',true);
                echo '<p class="alert alert-info">ساعت‌ها و زنگ‌های تفریح از جلسهٔ '.$date($proposal->timestart).
                    ' پیشنهاد شده‌اند. آن‌ها را بررسی کنید و برای این جلسه تأیید کنید.</p>';
                unset($missing[$key]);
            }
            echo '<form class="lca-fields" method="post" action="'.$url()->out().'">
                <input type="hidden" name="sesskey" value="'.sesskey().'">
                <label>شروع رسمی<input required type="time" step="1" name="start" value="'.$clock($initial->timestart??$s['a']).'"></label>
                <label>پایان رسمی<input required type="time" step="1" name="end" value="'.$clock($initial->timeend??$s['b']??($s['a']+3600)).'"></label>
                <div id="lca-breaks">';
            foreach ($savedbreaks ?: [[null,null]] as [$p,$r]) {
                echo '<div class="lca-break">
                    <label>شروع زنگ تفریح (اختیاری)<input type="time" name="pause[]" step="1" value="'.($p?$clock($p):'').'"></label>
                    <label>پایان زنگ تفریح<input type="time" name="resume[]" step="1" value="'.($r?$clock($r):'').'"></label>
                    <button type="button" class="btn btn-link">حذف زنگ تفریح</button></div>';
            }
            echo '</div><button type="button" class="btn btn-outline-primary" id="lca-add">افزودن زنگ تفریح</button>
                <button class="btn btn-primary" name="save" value="1">'.($proposal?'تأیید ساعت و محاسبه':'ثبت ساعت و محاسبه').'</button></form>';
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
                echo html_writer::span($label.' · '.$totals[$i],'mx-2');
            }
            echo '</div>';
        }
        if ($can('export')) {
            echo $link($url(['xlsx'=>1,'sesskey'=>sesskey()]),'دریافت اکسل');
        }
        echo '</div><div class="table-responsive"><table class="table"><thead><tr>';
        $displayhead = ['نقش','نام','نام خانوادگی','تأخیر','تعجیل','حضور مفید','درصد'];
        if (!$key) {
            array_unshift($displayhead,'جلسه');
        }
        $columns = array_map(fn($name)=>array_search($name,$head,true),$displayhead);
        foreach (array_merge($displayhead,['وضعیت پذیرش','ریز ورود و خروج']) as $h) {
            echo '<th>'.$h.'</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($body as $i=>$line) {
            $status = array_pop($line);
            echo '<tr>';
            foreach ($columns as $col) {
                echo '<td>'.s((string)$line[$col]).'</td>';
            }
            echo '<td><strong style="background:#'.$colors[$i].';color:'.($colors[$i]==='991B1B'?'white':'#172132').'">'.
                $status.'</strong></td><td>'.$extra[$i].'</td></tr>';
        }
        echo '</tbody></table></div>';
    } else if (!$missing && empty($proposal)) {
        echo '<p>ردیفی مطابق فیلترها و گروه کلاس پیدا نشد.</p>';
    }
}
echo '</section>';
echo $OUTPUT->footer();
