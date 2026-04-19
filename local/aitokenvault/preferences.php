<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

require_login();

$systemcontext = context_system::instance();
require_capability('local/aitokenvault:managetoken', $systemcontext);

$url = new moodle_url('/local/aitokenvault/preferences.php');
$PAGE->set_url($url);
$PAGE->set_context($systemcontext);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('preferencespage', 'local_aitokenvault'));
$PAGE->set_heading(get_string('preferencespage', 'local_aitokenvault'));

$record = \local_aitokenvault\token_repository::get_user_token_record((int) $USER->id);
$summary = \local_aitokenvault\token_repository::export_record_summary($record);
$form = new \local_aitokenvault\form\token_preferences_form($url, [
	'summary' => $summary,
	'hasrecord' => !empty($record),
]);

if ($form->is_cancelled()) {
	redirect($url);
}

if ($data = $form->get_data()) {
	$providerfamily = trim((string) $data->providerfamily);

	if (!empty($data->testconnection)) {
		$token = trim((string) $data->apitoken);
		if ($token === '') {
			try {
				$token = (string) (\local_aitokenvault\token_repository::get_user_token_plaintext((int) $USER->id, $providerfamily) ?? '');
			} catch (\Throwable $e) {
				redirect(
					$url,
					get_string('validation:decrypterror', 'local_aitokenvault'),
					null,
					\core\output\notification::NOTIFY_ERROR
				);
			}
		}

		$result = \local_aitokenvault\connection_tester::test_openai_compatible($token, (string) $data->endpointurl);
		\local_aitokenvault\token_repository::set_validation_result(
			(int) $USER->id,
			$providerfamily,
			(bool) $result['ok'],
			(string) $result['message']
		);

		redirect(
			$url,
			(string) $result['message'],
			null,
			$result['ok'] ? \core\output\notification::NOTIFY_SUCCESS : \core\output\notification::NOTIFY_ERROR
		);
	}

	if (!empty($data->deletetoken)) {
		\local_aitokenvault\token_repository::delete_user_token_record((int) $USER->id, $providerfamily);
		redirect($url, get_string('tokendeleted', 'local_aitokenvault'), null, \core\output\notification::NOTIFY_SUCCESS);
	}

	\local_aitokenvault\token_repository::save_user_token_record((int) $USER->id, [
		'providerfamily' => $providerfamily,
		'apitoken' => $data->apitoken,
		'endpointurl' => $data->endpointurl,
		'organizationid' => $data->organizationid,
		'projectid' => $data->projectid,
	]);

	redirect($url, get_string('tokensaved', 'local_aitokenvault'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();

$issue = \local_aitokenvault\crypto::get_configuration_issue();
if ($issue !== null) {
	echo $OUTPUT->notification(get_string($issue, 'local_aitokenvault'), 'warning');
}

$form->display();
echo $OUTPUT->footer();
