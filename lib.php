<?php
defined('MOODLE_INTERNAL') || die();

function local_connectattendance_before_footer() {
    global $PAGE;
    if ($PAGE->pagetype !== 'mod-adobeconnect-view' || !$PAGE->cm ||
            !has_capability('local/connectattendance:view', context_module::instance($PAGE->cm->id))) {
        return;
    }
    $url = new moodle_url('/local/connectattendance/index.php', ['id'=>$PAGE->cm->id]);
    $link = html_writer::link($url, 'گزارش حضور و غیاب', ['class'=>'btn btn-success']);
    $PAGE->requires->js_init_code("var b=document.querySelector('.aconbtnjoin') || document.querySelector('input[name=btnname]');
        var a=document.getElementById('lca-button'); if(b && a) b.after(a);");
    return html_writer::div($link, 'text-center my-2', ['id'=>'lca-button']);
}
