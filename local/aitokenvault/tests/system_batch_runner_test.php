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

/**
 * Tests for system_batch_runner.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\system_batch_runner
 */
class system_batch_runner_test extends \advanced_testcase {
    protected function tearDown(): void {
        system_batch_runner::reset_test_sender();
        parent::tearDown();
    }

    public function test_run_denies_when_system_token_missing(): void {
        $result = system_batch_runner::run([
            'systemtoken' => '',
        ]);

        $this->assertSame('denied', $result['status']);
        $this->assertSame('system_token_missing', $result['errorcode']);
    }

    public function test_run_succeeds_when_provider_returns_ok(): void {
        system_batch_runner::set_test_sender(
            fn($request) => new Response(200, [], json_encode([
                'id' => 'sys-batch-1',
                'model' => 'gpt-4o-mini',
                'usage' => [
                    'prompt_tokens' => 3,
                    'completion_tokens' => 5,
                ],
            ]))
        );

        $result = system_batch_runner::run([
            'systemtoken' => 'secret-system-token',
            'endpoint' => 'https://example.invalid/v1',
            'model' => 'gpt-4o-mini',
            'prompttext' => 'scheduled check',
        ]);

        $this->assertSame('success', $result['status']);
        $this->assertSame(8, $result['totaltokens']);
        $this->assertSame('sys-batch-1', $result['requestid']);
    }
}
