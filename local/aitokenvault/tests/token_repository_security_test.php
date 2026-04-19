<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\token_repository;

/**
 * Security-focused tests for token_repository.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\token_repository
 * @covers     \local_aitokenvault\crypto
 */
class token_repository_security_test extends \advanced_testcase {
    public function test_saved_token_is_not_stored_as_plaintext(): void {
        global $DB, $CFG;

        $this->resetAfterTest();
        $CFG->local_aitokenvault_key = 'unit-test-secret-key';

        $user = $this->getDataGenerator()->create_user();
        $rawtoken = 'sk-test-plaintext-1234567890';

        token_repository::save_user_token_record((int) $user->id, [
            'providerfamily' => 'openai',
            'apitoken' => $rawtoken,
            'endpointurl' => 'https://example.invalid/v1',
        ]);

        $record = $DB->get_record('local_aitokenvault_tokens', [
            'userid' => (int) $user->id,
            'providerfamily' => 'openai',
        ], '*', MUST_EXIST);

        $this->assertNotSame($rawtoken, (string) $record->tokenenc);
        $this->assertStringNotContainsString($rawtoken, (string) $record->tokenenc);
        $this->assertStringNotContainsString($rawtoken, (string) $record->tokenfingerprint);

        $plaintext = token_repository::get_user_token_plaintext((int) $user->id, 'openai');
        $this->assertSame($rawtoken, $plaintext);
    }

    public function test_mask_token_keeps_only_prefix_and_suffix(): void {
        $masked = token_repository::mask_token('sk-verysecrettoken1234');

        $this->assertStringStartsWith('sk-v', $masked);
        $this->assertStringEndsWith('1234', $masked);
        $this->assertStringNotContainsString('verysecrettoken', $masked);
    }

    public function test_mask_token_handles_short_token(): void {
        $masked = token_repository::mask_token('abc123');

        $this->assertSame('******', $masked);
    }
}
