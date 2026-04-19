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
use local_aitokenvault\adhoc_request_runner;
use local_aitokenvault\policy_checker;
use local_aitokenvault\task\run_user_originated;

/**
 * Integration-style tests for run_user_originated adhoc task.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\task\run_user_originated
 */
class run_user_originated_task_test extends \advanced_testcase {
    protected function tearDown(): void {
        adhoc_request_runner::reset_test_resolvers();
        policy_checker::reset_test_manager_resolver();
        parent::tearDown();
    }

    public function test_execute_records_denied_when_user_token_missing(): void {
        global $DB;

        $this->resetAfterTest();
        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return true;
            }
        });

        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => null
        );

        $task = new run_user_originated();
        $task->set_userid(12);
        $task->set_custom_data([
            'originatoruserid' => 12,
            'requestedaction' => 'generate_text',
            'payer' => 'user',
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'task-denied-1',
        ]);
        $task->execute();

        $record = $DB->get_record('local_aitokenvault_usage', ['requestid' => 'task-denied-1'], '*', MUST_EXIST);
        $this->assertSame('denied', $record->status);
        $this->assertSame('token_missing', $record->errorcode);
    }

    public function test_execute_records_success_when_token_available(): void {
        global $DB;

        $this->resetAfterTest();
        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return true;
            }
        });

        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => (object) [
                'tokenenc' => 'enc',
                'endpointurl' => 'https://example.invalid/v1',
            ],
            tokenresolver: fn(int $userid) => 'secret-token',
            sender: fn($request) => new Response(200, [], json_encode([
                'id' => '',
                'model' => 'gpt-4o-mini',
                'usage' => [
                    'prompt_tokens' => 9,
                    'completion_tokens' => 4,
                ],
            ]))
        );

        $task = new run_user_originated();
        $task->set_userid(12);
        $task->set_custom_data([
            'originatoruserid' => 12,
            'requestedaction' => 'generate_text',
            'payer' => 'user',
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'task-success-1',
        ]);
        $task->execute();

        $record = $DB->get_record('local_aitokenvault_usage', ['requestid' => 'task-success-1'], '*', MUST_EXIST);
        $this->assertSame('success', $record->status);
        $this->assertSame('user', $record->payer);
        $this->assertSame(13, (int) $record->totaltokens);
    }

    public function test_retry_does_not_change_existing_payer_for_same_requestid(): void {
        global $DB;

        $this->resetAfterTest();
        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return true;
            }
        });

        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => (object) [
                'tokenenc' => 'enc',
                'endpointurl' => 'https://example.invalid/v1',
            ],
            tokenresolver: fn(int $userid) => 'secret-token',
            sender: fn($request) => new Response(200, [], json_encode([
                'id' => '',
                'model' => 'gpt-4o-mini',
                'usage' => [
                    'prompt_tokens' => 1,
                    'completion_tokens' => 1,
                ],
            ]))
        );

        $first = new run_user_originated();
        $first->set_userid(12);
        $first->set_custom_data([
            'originatoruserid' => 12,
            'requestedaction' => 'generate_text',
            'payer' => 'user',
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'task-retry-1',
        ]);
        $first->execute();

        $retry = new run_user_originated();
        $retry->set_userid(12);
        $retry->set_custom_data([
            'originatoruserid' => 12,
            'requestedaction' => 'generate_text',
            'payer' => 'system',
            'requestmeta' => ['prompttext' => 'Hello again'],
            'requestid' => 'task-retry-1',
        ]);
        $retry->execute();

        $this->assertSame(1, $DB->count_records('local_aitokenvault_usage', ['requestid' => 'task-retry-1']));
        $record = $DB->get_record('local_aitokenvault_usage', ['requestid' => 'task-retry-1'], '*', MUST_EXIST);
        $this->assertSame('user', $record->payer);
    }

    /**
     * @dataProvider placement_success_provider
     */
    public function test_execute_succeeds_for_permitted_placement_actions(
        string $requestedaction,
        string $placement,
        string $requestid
    ): void {
        global $DB;

        $this->resetAfterTest();
        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return true;
            }
        });

        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => (object) [
                'tokenenc' => 'enc',
                'endpointurl' => 'https://example.invalid/v1',
            ],
            tokenresolver: fn(int $userid) => 'secret-token',
            sender: fn($request) => new Response(200, [], json_encode([
                'id' => '',
                'model' => 'gpt-4o-mini',
                'usage' => [
                    'prompt_tokens' => 2,
                    'completion_tokens' => 2,
                ],
            ]))
        );

        $task = new run_user_originated();
        $task->set_userid(12);
        $task->set_custom_data([
            'originatoruserid' => 12,
            'requestedaction' => $requestedaction,
            'placement' => $placement,
            'payer' => 'user',
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => $requestid,
        ]);
        $task->execute();

        $record = $DB->get_record('local_aitokenvault_usage', ['requestid' => $requestid], '*', MUST_EXIST);
        $this->assertSame('success', $record->status);
        $this->assertSame($requestedaction, $record->action);
    }

    public static function placement_success_provider(): array {
        return [
            'editor generate' => ['generate_text', 'aiplacement_editor', 'task-placement-editor-generate'],
            'courseassist summarise' => ['summarise_text', 'aiplacement_courseassist', 'task-placement-courseassist-summarise'],
            'courseassist explain' => ['explain_text', 'aiplacement_courseassist', 'task-placement-courseassist-explain'],
        ];
    }
}
