<?php
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $p = 'local_connectattendance';
    $settings = new admin_settingpage($p, get_string('pluginname', $p));
    $ADMIN->add('localplugins', $settings);
    if (is_siteadmin()) {
        $updateurl = new moodle_url('/local/connectattendance/updates.php');
        $ADMIN->add('localplugins', new admin_externalpage('local_connectattendance_updates',
            'به‌روزرسانی گزارش حضور و غیاب', $updateurl));
        if ($ADMIN->fulltree) {
            $releaseinfo = json_decode((string)get_config($p,'latest'),true);
            $installed = core_plugin_manager::instance()->get_plugin_info($p);
            $available = $releaseinfo && $installed && version_compare($releaseinfo['version'],$installed->release,'>');
            $settings->add(new admin_setting_heading($p.'/updates',
                $available ? 'نسخه جدید موجود است · '.s($releaseinfo['version']) : 'به‌روزرسانی افزونه',
                html_writer::link($updateurl,'بررسی نسخه و مدیریت نصب',['class'=>'btn btn-primary'])));
            $settings->add(new admin_setting_configcheckbox($p.'/autocheck','بررسی روزانه GitHub',
                'با اجرای کرون مودل، نسخه‌های رسمی و آزمایشی بررسی می‌شوند. نصب همیشه به تأیید مدیر نیاز دارد.',1));
        }
    }
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configtext($p.'/participantlimit',
            'حد نصاب شرکت‌کنندگان جلسات پایان‌یافته',
            'فقط جلسات پایان‌یافته با تعداد بیشتر از این عدد نمایش داده می‌شوند. مثلاً با عدد ۵، جلسات ۶ نفره و بیشتر دیده می‌شوند. صفر محدودیت را برمی‌دارد. جلسات زنده همیشه از این شرط معاف‌اند.',
            5, PARAM_INT, 6));
        $settings->add(new admin_setting_heading($p.'/roles', 'دسترسی گزارش',
            'به‌صورت پیش‌فرض فقط مدیر سایت دسترسی دارد. برای هر نقش ابتدا مشاهده گزارش و سپس مجوزهای مورد نیاز را در '.
            html_writer::link(new moodle_url('/admin/roles/manage.php'), 'تعریف نقش‌ها').' با جستجوی local/connectattendance فعال کنید.'));
        foreach (['full'=>['حداقل درصد حضور کامل',80], 'partial'=>['حداقل درصد حضور ناقص',50],
                  'low'=>['حداقل درصد حضور کم',10], 'days'=>['اعتبار کش ریز حضور به روز',30],
                  'minutes'=>['اعتبار فهرست جلسات به دقیقه',15]] as $key => [$title,$default]) {
            $max = ['days'=>90,'minutes'=>1440][$key] ?? 100;
            $settings->add(new admin_setting_configselect("$p/$key", $title,
                'حد نصاب کامل باید بیشتر از ناقص و ناقص بیشتر از کم باشد. صفر برای کش یعنی غیرفعال.',
                $default, array_combine(range($max===100?1:0,$max),range($max===100?1:0,$max))));
        }
    }
}

