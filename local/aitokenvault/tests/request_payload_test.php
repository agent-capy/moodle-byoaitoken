<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\task\request_payload;

/**
 * Tests for request_payload.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\task\request_payload
 */
class request_payload_test extends \advanced_testcase {
    public function test_from_array_strips_token_material(): void {
        $payload = request_payload::from_array([
            'originatoruserid' => 12,
            'requestedaction' => 'generate_text',
            'token' => 'abc',
            'apitoken' => 'def',
            'systemtoken' => 'ghi',
        ]);

        $this->assertArrayNotHasKey('token', $payload);
        $this->assertArrayNotHasKey('apitoken', $payload);
        $this->assertArrayNotHasKey('systemtoken', $payload);
    }

    public function test_from_array_generates_deterministic_requestid_when_missing(): void {
        $first = request_payload::from_array([
            'originatoruserid' => 7,
            'requestedaction' => 'generate_text',
            'contextid' => 9,
            'payer' => 'user',
            'providerinstanceid' => 22,
            'requestmeta' => ['prompttext' => 'Hello'],
        ]);

        $second = request_payload::from_array([
            'originatoruserid' => 7,
            'requestedaction' => 'generate_text',
            'contextid' => 9,
            'payer' => 'user',
            'providerinstanceid' => 22,
            'requestmeta' => ['prompttext' => 'Hello'],
        ]);

        $this->assertNotEmpty($first['requestid']);
        $this->assertSame($first['requestid'], $second['requestid']);
    }

    public function test_from_array_preserves_explicit_requestid(): void {
        $payload = request_payload::from_array([
            'requestid' => 'custom-id:123',
        ]);

        $this->assertSame('custom-id:123', $payload['requestid']);
    }

    public function test_from_array_preserves_placement(): void {
        $payload = request_payload::from_array([
            'placement' => 'aiplacement_editor',
        ]);

        $this->assertSame('aiplacement_editor', $payload['placement']);
    }
}
