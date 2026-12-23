<?php
defined('MOODLE_INTERNAL') || die();
foreach (['view', 'individual', 'edit', 'export', 'refresh'] as $name) {
    $capabilities['local/connectattendance:'.$name] = [
        'captype' => in_array($name, ['edit', 'refresh']) ? 'write' : 'read',
        'contextlevel' => CONTEXT_MODULE,
        'riskbitmask' => RISK_PERSONAL,
        'archetypes' => [],
    ];
}
