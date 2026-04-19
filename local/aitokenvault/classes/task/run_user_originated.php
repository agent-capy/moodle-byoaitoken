<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\task;

/**
 * Adhoc task for user-originated AI requests.
 *
 * This class only preserves execution context and logs orchestration metadata.
 * Provider-specific execution wiring is added in a later phase.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class run_user_originated extends \core\task\adhoc_task {
    /**
     * Task display name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:user_originated', 'local_aitokenvault');
    }

    /**
     * Execute the queued user-originated task.
     *
     * @return void
     */
    public function execute(): void {
        $data = (array) $this->get_custom_data();
        $payload = request_payload::from_array($data);

        if (
            !empty($payload['requestid'])
            && class_exists(\local_aitokenvault\usage_ledger::class)
            && \local_aitokenvault\usage_ledger::has_requestid((string) $payload['requestid'])
        ) {
            mtrace('local_aitokenvault adhoc task skipped duplicate requestid.');
            return;
        }

        $result = \local_aitokenvault\adhoc_request_runner::run($payload);

        if (class_exists(\local_aitokenvault\usage_ledger::class)) {
            \local_aitokenvault\usage_ledger::record_once([
                'userid' => $this->get_userid() ?: null,
                'originatoruserid' => $payload['originatoruserid'],
                'payer' => $payload['payer'],
                'executionmode' => 'adhoc',
                'providerinstanceid' => $payload['providerinstanceid'],
                'providerfamily' => 'openai',
                'action' => (string) ($payload['requestedaction'] ?? 'adhoc_request'),
                'contextid' => $payload['contextid'],
                'status' => (string) ($result['status'] ?? 'failed'),
                'errortype' => $result['errortype'] ?? null,
                'errorcode' => $result['errorcode'] ?? null,
                'requesttokens' => (int) ($result['requesttokens'] ?? 0),
                'responsetokens' => (int) ($result['responsetokens'] ?? 0),
                'totaltokens' => (int) ($result['totaltokens'] ?? 0),
                'modelname' => $result['modelname'] ?? null,
                'requestid' => $result['requestid'] ?? ($payload['requestid'] ?? null),
            ]);
        }

        $retryable = !empty($result['retryable']) ? 'yes' : 'no';
        $requestid = (string) ($result['requestid'] ?? ($payload['requestid'] ?? ''));
        $errortype = (string) ($result['errortype'] ?? '');
        mtrace(
            'local_aitokenvault adhoc task executed with status: ' . (string) ($result['status'] ?? 'unknown')
            . ', errortype: ' . ($errortype !== '' ? $errortype : 'none')
            . ', retryable: ' . $retryable
            . ', requestid: ' . ($requestid !== '' ? $requestid : 'none')
        );
    }
}
