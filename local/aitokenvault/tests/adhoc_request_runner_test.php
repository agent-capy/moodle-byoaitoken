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
use local_aitokenvault\access_policy;
use local_aitokenvault\policy_checker;
use local_aitokenvault\adhoc_request_runner;

/**
 * Tests for adhoc_request_runner.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\adhoc_request_runner
 */
class adhoc_request_runner_test extends \advanced_testcase {
    protected function tearDown(): void {
        adhoc_request_runner::reset_test_resolvers();
        access_policy::reset_test_capability_resolver();
        set_config('restrictstudentai', 0, 'local_aitokenvault');
        policy_checker::reset_test_manager_resolver();
        parent::tearDown();
    }

    public function test_run_denies_when_policy_not_accepted(): void {
        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return false;
            }
        });

        $result = adhoc_request_runner::run([
            'requestedaction' => 'generate_text',
            'originatoruserid' => 10,
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'req-policy',
        ]);

        $this->assertSame('denied', $result['status']);
        $this->assertSame('policy_required', $result['errorcode']);
        $this->assertFalse($result['retryable']);
    }

    public function test_run_denies_unknown_action(): void {
        $result = adhoc_request_runner::run([
            'requestedaction' => 'unknown_action',
            'requestid' => 'req-1',
        ]);

        $this->assertSame('denied', $result['status']);
        $this->assertSame('action_not_permitted', $result['errorcode']);
        $this->assertFalse($result['retryable']);
    }

    public function test_run_denies_when_token_missing(): void {
        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => null
        );

        $result = adhoc_request_runner::run([
            'requestedaction' => 'generate_text',
            'originatoruserid' => 10,
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'req-2',
        ]);

        $this->assertSame('denied', $result['status']);
        $this->assertSame('token_missing', $result['errorcode']);
        $this->assertFalse($result['retryable']);
    }

    public function test_run_denies_when_action_not_permitted_for_placement(): void {
        $result = adhoc_request_runner::run([
            'requestedaction' => 'summarise_text',
            'originatoruserid' => 10,
            'placement' => 'aiplacement_editor',
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'req-placement',
        ]);

        $this->assertSame('denied', $result['status']);
        $this->assertSame('action_not_permitted', $result['errorcode']);
        $this->assertFalse($result['retryable']);
    }

    public function test_run_denies_when_capability_is_missing_under_restriction(): void {
        set_config('restrictstudentai', 1, 'local_aitokenvault');
        access_policy::set_test_capability_resolver(fn(int $userid, ?int $contextid): bool => false);

        $result = adhoc_request_runner::run([
            'requestedaction' => 'generate_text',
            'originatoruserid' => 10,
            'contextid' => 55,
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'req-capability',
        ]);

        $this->assertSame('denied', $result['status']);
        $this->assertSame('capability_required', $result['errorcode']);
        $this->assertFalse($result['retryable']);
    }

    public function test_run_succeeds_and_normalises_endpoint(): void {
        $captureduri = '';
        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => (object) [
                'tokenenc' => 'enc',
                'endpointurl' => 'https://example.invalid/v1',
            ],
            tokenresolver: fn(int $userid) => 'secret-token',
            sender: function($request) use (&$captureduri) {
                $captureduri = (string) $request->getUri();
                return new Response(200, [], json_encode([
                    'id' => 'provider-123',
                    'model' => 'gpt-4o-mini',
                    'usage' => [
                        'prompt_tokens' => 11,
                        'completion_tokens' => 7,
                    ],
                ]));
            }
        );

        $result = adhoc_request_runner::run([
            'requestedaction' => 'generate_text',
            'originatoruserid' => 10,
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'req-3',
        ]);

        $this->assertSame('success', $result['status']);
        $this->assertSame('https://example.invalid/v1/chat/completions', $captureduri);
        $this->assertSame(18, $result['totaltokens']);
        $this->assertSame('provider-123', $result['requestid']);
    }

    public function test_run_marks_network_error_retryable(): void {
        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => (object) [
                'tokenenc' => 'enc',
                'endpointurl' => 'https://example.invalid/v1',
            ],
            tokenresolver: fn(int $userid) => 'secret-token',
            sender: function($request) {
                throw new \RuntimeException('Connection timed out');
            }
        );

        $result = adhoc_request_runner::run([
            'requestedaction' => 'generate_text',
            'originatoruserid' => 10,
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'req-4',
        ]);

        $this->assertSame('failed', $result['status']);
        $this->assertSame('network_error', $result['errorcode']);
        $this->assertTrue($result['retryable']);
    }

    public function test_run_masks_token_like_values_from_exception_message(): void {
        $rawtoken = 'sk-sensitive-secret-123456789';

        adhoc_request_runner::set_test_resolvers(
            tokenrecordresolver: fn(int $userid) => (object) [
                'tokenenc' => 'enc',
                'endpointurl' => 'https://example.invalid/v1',
            ],
            tokenresolver: fn(int $userid) => 'secret-token',
            sender: function($request) use ($rawtoken) {
                throw new \RuntimeException('Bearer ' . $rawtoken . ' upstream failure');
            }
        );

        $result = adhoc_request_runner::run([
            'requestedaction' => 'generate_text',
            'originatoruserid' => 10,
            'requestmeta' => ['prompttext' => 'Hello'],
            'requestid' => 'req-5',
        ]);

        $this->assertSame('failed', $result['status']);
        $this->assertSame('network_error', $result['errorcode']);
        $this->assertStringNotContainsString($rawtoken, (string) $result['message']);
        $this->assertNotSame('', (string) ($result['hint'] ?? ''));
    }
}
