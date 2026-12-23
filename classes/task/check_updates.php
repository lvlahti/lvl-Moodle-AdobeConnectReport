<?php
namespace local_connectattendance\task;
defined('MOODLE_INTERNAL') || die();

class check_updates extends \core\task\scheduled_task {
    public function get_name() {
        return 'بررسی روزانه نسخه گزارش حضور و غیاب';
    }

    public function execute() {
        $enabled = get_config('local_connectattendance','autocheck');
        if ($enabled === false || (int)$enabled === 1) {
            \local_connectattendance\updater::check();
        }
    }
}
