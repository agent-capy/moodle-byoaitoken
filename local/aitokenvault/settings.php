<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Admin settings for local_aitokenvault.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_aitokenvault',
        get_string('pluginname', 'local_aitokenvault')
    );

    $settings->add(new admin_setting_configcheckbox(
        'local_aitokenvault/enablebyotokens',
        get_string('settings:enablebyotokens', 'local_aitokenvault'),
        get_string('settings:enablebyotokens_desc', 'local_aitokenvault'),
        1
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_aitokenvault/allowfallback',
        get_string('settings:allowfallback', 'local_aitokenvault'),
        get_string('settings:allowfallback_desc', 'local_aitokenvault'),
        0
    ));

    $settings->add(new admin_setting_configcheckbox(
        'local_aitokenvault/restrictstudentai',
        get_string('settings:restrictstudentai', 'local_aitokenvault'),
        get_string('settings:restrictstudentai_desc', 'local_aitokenvault'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_aitokenvault/defaultproviderfamily',
        get_string('settings:defaultproviderfamily', 'local_aitokenvault'),
        get_string('settings:defaultproviderfamily_desc', 'local_aitokenvault'),
        'openai',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_aitokenvault/monthlysoftlimit',
        get_string('settings:monthlysoftlimit', 'local_aitokenvault'),
        get_string('settings:monthlysoftlimit_desc', 'local_aitokenvault'),
        0,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_aitokenvault/nonbyolimitdaily',
        get_string('settings:nonbyolimitdaily', 'local_aitokenvault'),
        get_string('settings:nonbyolimitdaily_desc', 'local_aitokenvault'),
        0,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_aitokenvault/nonbyolimitweekly',
        get_string('settings:nonbyolimitweekly', 'local_aitokenvault'),
        get_string('settings:nonbyolimitweekly_desc', 'local_aitokenvault'),
        0,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'local_aitokenvault/nonbyolimitmonthly',
        get_string('settings:nonbyolimitmonthly', 'local_aitokenvault'),
        get_string('settings:nonbyolimitmonthly_desc', 'local_aitokenvault'),
        0,
        PARAM_INT
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'local_aitokenvault/systemtoken',
        get_string('settings:systemtoken', 'local_aitokenvault'),
        get_string('settings:systemtoken_desc', 'local_aitokenvault'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'local_aitokenvault/systemendpoint',
        get_string('settings:systemendpoint', 'local_aitokenvault'),
        get_string('settings:systemendpoint_desc', 'local_aitokenvault'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configtext(
        'local_aitokenvault/systemmodel',
        get_string('settings:systemmodel', 'local_aitokenvault'),
        get_string('settings:systemmodel_desc', 'local_aitokenvault'),
        'gpt-4o-mini',
        PARAM_RAW_TRIMMED
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_aitokenvault/systembatchprompt',
        get_string('settings:systembatchprompt', 'local_aitokenvault'),
        get_string('settings:systembatchprompt_desc', 'local_aitokenvault'),
        'Scheduled system batch health check.',
        PARAM_RAW_TRIMMED
    ));

    if ($ADMIN->locate('localplugins')) {
        $ADMIN->add('localplugins', $settings);

        $ADMIN->add('localplugins', new admin_externalpage(
            'local_aitokenvault_preferences',
            get_string('preferencespage', 'local_aitokenvault'),
            new moodle_url('/local/aitokenvault/preferences.php'),
            'local/aitokenvault:managetoken'
        ));
    }
}
