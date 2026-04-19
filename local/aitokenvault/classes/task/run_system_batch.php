<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\task;

/**
 * Scheduled system batch placeholder.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class run_system_batch extends \core\task\scheduled_task {
    /**
     * Task display name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('task:system_batch', 'local_aitokenvault');
    }

    /**
     * Execute scheduled system batch orchestration.
     *
     * @return void
     */
    public function execute(): void {
        $result = \local_aitokenvault\system_batch_runner::run([
            'systemtoken' => (string) get_config('local_aitokenvault', 'systemtoken'),
            'endpoint' => (string) get_config('local_aitokenvault', 'systemendpoint'),
            'model' => (string) get_config('local_aitokenvault', 'systemmodel'),
            'prompttext' => (string) get_config('local_aitokenvault', 'systembatchprompt'),
        ]);
        $summary = \local_aitokenvault\batch_outcome::summarise([$result]);

        $requestid = trim((string) ($result['requestid'] ?? ''));
        if ($requestid === '') {
            $requestid = 'scheduled_batch_' . date('YmdHi');
        }

        if (class_exists(\local_aitokenvault\usage_ledger::class)) {
            \local_aitokenvault\usage_ledger::record_once([
                'userid' => null,
                'originatoruserid' => null,
                'payer' => 'system',
                'executionmode' => 'scheduled',
                'providerinstanceid' => null,
                'providerfamily' => 'openai',
                'action' => 'system_batch_run',
                'status' => $summary['status'],
                'errortype' => $result['errortype'] ?? null,
                'errorcode' => $result['errorcode'] ?? null,
                'requesttokens' => (int) ($result['requesttokens'] ?? 0),
                'responsetokens' => (int) ($result['responsetokens'] ?? 0),
                'totaltokens' => (int) ($result['totaltokens'] ?? 0),
                'modelname' => $result['modelname'] ?? null,
                'requestid' => $requestid,
            ]);
        }

        mtrace('local_aitokenvault scheduled system batch executed with status: ' . ($result['status'] ?? 'unknown'));
    }
}
