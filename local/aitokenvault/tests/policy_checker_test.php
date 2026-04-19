<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\policy_checker;

/**
 * Tests for policy_checker.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\policy_checker
 */
class policy_checker_test extends \advanced_testcase {
    protected function tearDown(): void {
        policy_checker::reset_test_manager_resolver();
        parent::tearDown();
    }

    public function test_is_policy_accepted_returns_false_when_manager_says_false(): void {
        policy_checker::set_test_manager_resolver(fn() => new class {
            public function get_user_policy_status(int $userid): bool {
                return false;
            }
        });

        $this->assertFalse(policy_checker::is_policy_accepted(7));
    }

    public function test_is_policy_accepted_fails_open_when_api_unavailable(): void {
        policy_checker::set_test_manager_resolver(fn() => new class {
        });

        $this->assertTrue(policy_checker::is_policy_accepted(7));
    }
}
