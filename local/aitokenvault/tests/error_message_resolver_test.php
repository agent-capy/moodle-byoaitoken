<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\error_message_resolver;

/**
 * Tests for error_message_resolver.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\error_message_resolver
 */
class error_message_resolver_test extends \advanced_testcase {
    public function test_sanitize_raw_message_masks_token_like_values(): void {
        $raw = 'Authorization: Bearer sk-abc123456789 and email test@example.com';
        $safe = error_message_resolver::sanitize_raw_message($raw);

        $this->assertStringNotContainsString('sk-abc123456789', $safe);
        $this->assertStringNotContainsString('test@example.com', $safe);
    }

    public function test_resolve_returns_message_and_hint_for_policy_required(): void {
        $resolved = error_message_resolver::resolve('policy_required');

        $this->assertNotSame('', $resolved['message']);
        $this->assertNotSame('', $resolved['hint']);
    }

    public function test_resolve_returns_message_and_hint_for_capability_required(): void {
        $resolved = error_message_resolver::resolve('capability_required');

        $this->assertNotSame('', $resolved['message']);
        $this->assertNotSame('', $resolved['hint']);
    }

    public function test_resolve_returns_message_and_hint_for_non_byo_usage_limit(): void {
        $resolved = error_message_resolver::resolve('non_byo_usage_limit_exceeded');

        $this->assertNotSame('', $resolved['message']);
        $this->assertNotSame('', $resolved['hint']);
    }

    public function test_resolve_appends_sanitized_detail_for_retryable_provider_error(): void {
        $resolved = error_message_resolver::resolve(
            'provider_server_error',
            'Temporary backend issue for sk-abcd123456789'
        );

        $this->assertStringContainsString('(', $resolved['message']);
        $this->assertStringNotContainsString('sk-abcd123456789', $resolved['message']);
    }

    public function test_build_admin_diagnostics_contains_core_fields(): void {
        $diag = error_message_resolver::build_admin_diagnostics(
            'rate_limit',
            'rate_limit',
            true,
            'req-100'
        );

        $this->assertStringContainsString('errortype=rate_limit', $diag);
        $this->assertStringContainsString('retryable=yes', $diag);
        $this->assertStringContainsString('requestid=req-100', $diag);
    }
}
