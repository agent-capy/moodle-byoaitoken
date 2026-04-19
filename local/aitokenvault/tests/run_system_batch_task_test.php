<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use GuzzleHttp\Psr7\Response;
use local_aitokenvault\system_batch_runner;
use local_aitokenvault\task\run_system_batch;

/**
 * Integration-style tests for scheduled system batch task.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\task\run_system_batch
 */
class run_system_batch_task_test extends \advanced_testcase {
    protected function tearDown(): void {
        system_batch_runner::reset_test_sender();
        parent::tearDown();
    }

    public function test_execute_records_denied_when_system_token_missing(): void {
        global $DB;

        $this->resetAfterTest();
        set_config('systemtoken', '', 'local_aitokenvault');

        $task = new run_system_batch();
        $task->execute();

        $records = $DB->get_records('local_aitokenvault_usage', ['action' => 'system_batch_run']);
        $this->assertCount(1, $records);
        $record = reset($records);
        $this->assertSame('system', $record->payer);
        $this->assertSame('scheduled', $record->executionmode);
        $this->assertSame('denied', $record->status);
        $this->assertSame('system_token_missing', $record->errorcode);
    }

    public function test_execute_records_success_with_system_token(): void {
        global $DB;

        $this->resetAfterTest();
        set_config('systemtoken', 'secret-system-token', 'local_aitokenvault');
        set_config('systemendpoint', 'https://example.invalid/v1', 'local_aitokenvault');
        set_config('systemmodel', 'gpt-4o-mini', 'local_aitokenvault');
        set_config('systembatchprompt', 'health check', 'local_aitokenvault');

        system_batch_runner::set_test_sender(
            fn($request) => new Response(200, [], json_encode([
                'id' => 'scheduled-1',
                'model' => 'gpt-4o-mini',
                'usage' => [
                    'prompt_tokens' => 2,
                    'completion_tokens' => 3,
                ],
            ]))
        );

        $task = new run_system_batch();
        $task->execute();

        $record = $DB->get_record('local_aitokenvault_usage', ['requestid' => 'scheduled-1'], '*', MUST_EXIST);
        $this->assertSame('success', $record->status);
        $this->assertSame('system', $record->payer);
        $this->assertSame(5, (int) $record->totaltokens);
    }
}
