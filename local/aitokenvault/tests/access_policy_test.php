<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\access_policy;

/**
 * Tests for access_policy.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\access_policy
 */
class access_policy_test extends \advanced_testcase {
    protected function tearDown(): void {
        access_policy::reset_test_capability_resolver();
        set_config('restrictstudentai', 0, 'local_aitokenvault');
        parent::tearDown();
    }

    public function test_can_user_use_ai_returns_true_when_restriction_disabled(): void {
        set_config('restrictstudentai', 0, 'local_aitokenvault');
        access_policy::set_test_capability_resolver(fn(int $userid, ?int $contextid): bool => false);

        $this->assertTrue(access_policy::can_user_use_ai(10, 7));
    }

    public function test_can_user_use_ai_requires_capability_when_restriction_enabled(): void {
        set_config('restrictstudentai', 1, 'local_aitokenvault');
        access_policy::set_test_capability_resolver(fn(int $userid, ?int $contextid): bool => false);

        $this->assertFalse(access_policy::can_user_use_ai(10, 7));
    }

    public function test_can_user_use_ai_allows_when_resolver_grants_capability(): void {
        set_config('restrictstudentai', 1, 'local_aitokenvault');
        access_policy::set_test_capability_resolver(fn(int $userid, ?int $contextid): bool => true);

        $this->assertTrue(access_policy::can_user_use_ai(10, 7));
    }
}