<?php
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $p = 'local_connectattendance';
    $settings = new admin_settingpage($p, get_string('pluginname', $p));
    $ADMIN->add('localplugins', $settings);
    if ($ADMIN->fulltree) {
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

