<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_connectattendance_upgrade($oldversion) {
    global $DB;
    if ($oldversion < 2026122303) {
        $manager = $DB->get_manager();
        $table = new xmldb_table('local_connectattendance');
        $field = new xmldb_field('breaktimes', XMLDB_TYPE_TEXT, null, null, null, null, null, 'timeend');
        if (!$manager->field_exists($table,$field)) {
            $manager->add_field($table,$field);
        }
        upgrade_plugin_savepoint(true,2026122303,'local','connectattendance');
    }
    if ($oldversion < 2026122306) {
        $manager = $DB->get_manager();
        $table = new xmldb_table('local_connectattendance');
        $field = new xmldb_field('roomscoid', XMLDB_TYPE_INTEGER, '18', null, null, null, null, 'breaktimes');
        if (!$manager->field_exists($table,$field)) {
            $manager->add_field($table,$field);
        }
        upgrade_plugin_savepoint(true,2026122306,'local','connectattendance');
    }
    return true;
}
