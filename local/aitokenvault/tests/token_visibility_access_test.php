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
 * Security tests for cross-user token visibility controls.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\token_repository
 */
class token_visibility_access_test extends \advanced_testcase {
    public function test_user_cannot_view_other_users_token_status_without_capability(): void {
        global $CFG;

        $this->resetAfterTest();
        $CFG->local_aitokenvault_key = 'unit-test-secret-key';

        $owner = $this->getDataGenerator()->create_user();
        $viewer = $this->getDataGenerator()->create_user();

        token_repository::save_user_token_record((int) $owner->id, [
            'providerfamily' => 'openai',
            'apitoken' => 'sk-owner-token-123456',
            'endpointurl' => 'https://example.invalid/v1',
        ]);

        $this->setUser($viewer);
        $this->expectException(\required_capability_exception::class);

        token_repository::get_viewable_record_summary((int) $owner->id, 'openai');
    }

    public function test_manager_can_view_other_users_token_status_without_plaintext(): void {
        global $CFG;

        $this->resetAfterTest();
        $CFG->local_aitokenvault_key = 'unit-test-secret-key';

        $owner = $this->getDataGenerator()->create_user();

        token_repository::save_user_token_record((int) $owner->id, [
            'providerfamily' => 'openai',
            'apitoken' => 'sk-owner-token-abcdef',
            'endpointurl' => 'https://example.invalid/v1',
        ]);

        $this->setAdminUser();
        $summary = token_repository::get_viewable_record_summary((int) $owner->id, 'openai');

        $this->assertArrayHasKey('maskedtoken', $summary);
        $this->assertNotSame('', (string) $summary['maskedtoken']);
        $this->assertStringNotContainsString('sk-owner-token-abcdef', (string) $summary['maskedtoken']);
    }
}
