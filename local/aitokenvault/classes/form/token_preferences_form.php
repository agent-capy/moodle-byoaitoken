<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\form;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Token preferences form.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class token_preferences_form extends \moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    public function definition(): void {
        $mform = $this->_form;
        $summary = $this->_customdata['summary'] ?? [];
        $hasrecord = !empty($this->_customdata['hasrecord']);

        $mform->addElement('header', 'vaultheader', get_string('preferencespage', 'local_aitokenvault'));

        $mform->addElement(
            'static',
            'billingnotice',
            get_string('billingnotice', 'local_aitokenvault'),
            get_string('billingnotice_desc', 'local_aitokenvault')
        );

        $mform->addElement('select', 'providerfamily', get_string('providerfamily', 'local_aitokenvault'), [
            'openai' => get_string('providerfamily:openai', 'local_aitokenvault'),
        ]);
        $mform->setType('providerfamily', PARAM_ALPHANUMEXT);
        $mform->setDefault('providerfamily', $summary['providerfamily'] ?? 'openai');

        $mform->addElement('passwordunmask', 'apitoken', get_string('apitoken', 'local_aitokenvault'));
        $mform->setType('apitoken', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('apitoken', 'apitoken', 'local_aitokenvault');

        if ($hasrecord && !empty($summary['maskedtoken'])) {
            $mform->addElement(
                'static',
                'maskedtoken',
                get_string('storedtoken', 'local_aitokenvault'),
                s($summary['maskedtoken'])
            );
        }

        $mform->addElement('text', 'endpointurl', get_string('endpointurl', 'local_aitokenvault'), ['size' => 64]);
        $mform->setType('endpointurl', PARAM_URL);
        $mform->addHelpButton('endpointurl', 'endpointurl', 'local_aitokenvault');

        $mform->addElement('text', 'organizationid', get_string('organizationid', 'local_aitokenvault'), ['size' => 40]);
        $mform->setType('organizationid', PARAM_TEXT);

        $mform->addElement('text', 'projectid', get_string('projectid', 'local_aitokenvault'), ['size' => 40]);
        $mform->setType('projectid', PARAM_TEXT);

        $statuslabel = get_string('status:' . ($summary['status'] ?? 'untested'), 'local_aitokenvault');
        $mform->addElement('static', 'currentstatus', get_string('currentstatus', 'local_aitokenvault'), $statuslabel);

        $validated = !empty($summary['lastvalidatedat'])
            ? userdate((int) $summary['lastvalidatedat'])
            : get_string('nevervalidated', 'local_aitokenvault');
        $mform->addElement('static', 'lastvalidatedat', get_string('lastvalidatedat', 'local_aitokenvault'), $validated);

        if (!empty($summary['lastvalidationresult'])) {
            $mform->addElement(
                'static',
                'lastvalidationresult',
                get_string('lastvalidationresult', 'local_aitokenvault'),
                format_string((string) $summary['lastvalidationresult'])
            );
        }

        $mform->addElement('advcheckbox', 'billingconsent', get_string('billingconsent', 'local_aitokenvault'));
        $mform->setType('billingconsent', PARAM_BOOL);
        $mform->addHelpButton('billingconsent', 'billingconsent', 'local_aitokenvault');

        $buttonarray = [];
        $buttonarray[] = $mform->createElement('submit', 'savechanges', get_string('savetoken', 'local_aitokenvault'));
        $buttonarray[] = $mform->createElement('submit', 'testconnection', get_string('testconnection', 'local_aitokenvault'));
        if ($hasrecord) {
            $buttonarray[] = $mform->createElement('submit', 'deletetoken', get_string('deletetoken', 'local_aitokenvault'));
        }
        $buttonarray[] = $mform->createElement('cancel');
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);
    }

    /**
     * Form validation.
     *
     * @param array $data Form data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files): array {
        $errors = [];

        if (!empty($data['deletetoken'])) {
            return $errors;
        }

        $hasrecord = !empty($this->_customdata['hasrecord']);
        if (!$hasrecord && trim((string) ($data['apitoken'] ?? '')) === '') {
            $errors['apitoken'] = get_string('err:tokenrequired', 'local_aitokenvault');
        }

        if (!empty($data['savechanges']) && empty($data['billingconsent'])) {
            $errors['billingconsent'] = get_string('err:billingconsentrequired', 'local_aitokenvault');
        }

        $endpointurl = trim((string) ($data['endpointurl'] ?? ''));
        if ($endpointurl !== '' && !filter_var($endpointurl, FILTER_VALIDATE_URL)) {
            $errors['endpointurl'] = get_string('err:endpointurl', 'local_aitokenvault');
        }

        return $errors;
    }
}
