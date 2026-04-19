<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

/**
 * Hook listener for the BYO token router provider.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_listener {
    /**
     * Add provider instance settings for Moodle 5.0+.
     *
     * @param object $hook Hook payload.
     */
    public static function set_form_definition_for_aiprovider_byotokenrouter(object $hook): void {
        if (!compat::is_moodle_50_or_later()) {
            return;
        }

        if (!property_exists($hook, 'plugin') || !property_exists($hook, 'mform')) {
            return;
        }

        if ($hook->plugin !== 'aiprovider_byotokenrouter') {
            return;
        }

        $mform = $hook->mform;

        $mform->addElement(
            'passwordunmask',
            'systemtoken',
            get_string('systemtoken', 'aiprovider_byotokenrouter')
        );
        $mform->setType('systemtoken', PARAM_TEXT);
        $mform->addHelpButton('systemtoken', 'systemtoken', 'aiprovider_byotokenrouter');

        $mform->addElement(
            'text',
            'systemendpoint',
            get_string('systemendpoint', 'aiprovider_byotokenrouter')
        );
        $mform->setType('systemendpoint', PARAM_URL);
        $mform->addHelpButton('systemendpoint', 'systemendpoint', 'aiprovider_byotokenrouter');

        $mform->addRule(
            'systemendpoint',
            get_string('err:systemendpoint', 'aiprovider_byotokenrouter'),
            'regex',
            '/^https:\/\//i',
            'client'
        );

        $mform->addElement(
            'text',
            'defaultmodel',
            get_string('defaultmodel', 'aiprovider_byotokenrouter')
        );
        $mform->setType('defaultmodel', PARAM_TEXT);
        $mform->setDefault('defaultmodel', 'gpt-4o-mini');
        $mform->addHelpButton('defaultmodel', 'defaultmodel', 'aiprovider_byotokenrouter');

        $mform->addElement(
            'advcheckbox',
            'allowfallback',
            get_string('allowfallback', 'aiprovider_byotokenrouter')
        );
        $mform->setType('allowfallback', PARAM_BOOL);
        $mform->addHelpButton('allowfallback', 'allowfallback', 'aiprovider_byotokenrouter');
    }
}
