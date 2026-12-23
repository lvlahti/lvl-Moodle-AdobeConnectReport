<?php
use local_connectattendance\updater;
require_once('../../config.php');
require_once($CFG->libdir.'/adminlib.php');
admin_externalpage_setup('local_connectattendance_updates');
if (!is_siteadmin()) {
    throw new moodle_exception('nopermissions','error','','مدیریت به‌روزرسانی');
}
$url = new moodle_url('/local/connectattendance/updates.php');
$p = updater::COMPONENT;
$plugin = core_plugin_manager::instance()->get_plugin_info($p);
$error = '';
if (data_submitted()) {
    require_sesskey();
    try {
        if (optional_param('prepare',0,PARAM_BOOL)) {
            $next = updater::prepare(required_param('approved',PARAM_ALPHANUM));
        } else {
            updater::check();
            $next = $url;
        }
    } catch (Throwable $e) {
        $error = $e instanceof RuntimeException ? $e->getMessage() : 'عملیات انجام نشد. اتصال و مجوز نصب را بررسی کنید.';
    }
    if (!$error) {
        redirect($next);
    }
}
$cfg = get_config($p);
$latest = json_decode($cfg->latest ?? '',true);
$new = $latest && version_compare($latest['version'],$plugin->release,'>');
echo $OUTPUT->header();
echo $OUTPUT->heading('به‌روزرسانی گزارش حضور و غیاب');
if ($error || !empty($cfg->checkfailed)) {
    echo $OUTPUT->notification(s($error ?: 'آخرین بررسی ناموفق بود. اطلاعات قبلی نمایش داده می‌شود.'),'warning');
}
$table = new html_table();
$table->data = [
    ['نسخه نصب‌شده',s($plugin->release)],
    ['آخرین نسخه یافت‌شده',s($latest['version'] ?? 'هنوز بررسی نشده')],
    ['آخرین تلاش',empty($cfg->lastattempt)?'—':(new IntlDateFormatter('fa_IR@calendar=persian',
        0,0,'Asia/Tehran',IntlDateFormatter::TRADITIONAL,'d MMMM yyyy · HH:mm'))->format((int)$cfg->lastattempt)],
    ['بررسی روزانه',($cfg->autocheck??1)?'فعال':'غیرفعال'],
];
echo html_writer::table($table);
echo $OUTPUT->single_button($url,'بررسی نسخه جدید','post');
if ($latest) {
    echo $OUTPUT->notification($new?'نسخه جدید آماده است.':'نسخه جدیدتری یافت نشد.',$new?'info':'success');
    echo html_writer::tag('h4','تغییرات نسخه');
    echo html_writer::div(nl2br(s($latest['notes'])));
    echo html_writer::link('https://github.com/'.updater::REPO.'/releases','مشاهده انتشارها در GitHub');
    if ($new && empty($CFG->disableupdateautodeploy)) {
        echo '<p>با این دکمه بسته دانلود و اعتبارسنجی می‌شود. نصب فقط پس از تأیید شما در صفحه بعدی مودل آغاز می‌شود.</p>';
        $action = new moodle_url($url,['prepare'=>1,'approved'=>$latest['hash']]);
        echo $OUTPUT->single_button($action,'به‌روزرسانی افزونه و ادامه به تأیید مودل','post');
    } else if ($new) {
        echo '<p>نصب از پنل در تنظیمات سرور غیرفعال است.</p>';
    }
}
echo $OUTPUT->footer();

