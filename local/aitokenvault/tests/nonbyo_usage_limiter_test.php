<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\nonbyo_usage_limiter;

/**
 * Tests for nonbyo_usage_limiter.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\nonbyo_usage_limiter
 */
class nonbyo_usage_limiter_test extends \advanced_testcase {
    protected function tearDown(): void {
        nonbyo_usage_limiter::reset_test_usage_counter_resolver();
        set_config('nonbyolimitdaily', 0, 'local_aitokenvault');
        set_config('nonbyolimitweekly', 0, 'local_aitokenvault');
        set_config('nonbyolimitmonthly', 0, 'local_aitokenvault');
        parent::tearDown();
    }

    public function test_evaluate_returns_not_limited_when_all_limits_disabled(): void {
        nonbyo_usage_limiter::set_test_usage_counter_resolver(
            fn(int $userid, int $since, int $until): int => 999
        );

        $result = nonbyo_usage_limiter::evaluate(10);
        $this->assertFalse($result['limited']);
    }

    public function test_evaluate_enforces_daily_limit_first(): void {
        set_config('nonbyolimitdaily', 2, 'local_aitokenvault');
        set_config('nonbyolimitweekly', 20, 'local_aitokenvault');
        set_config('nonbyolimitmonthly', 200, 'local_aitokenvault');

        nonbyo_usage_limiter::set_test_usage_counter_resolver(
            fn(int $userid, int $since, int $until): int => 2
        );

        $result = nonbyo_usage_limiter::evaluate(10);
        $this->assertTrue($result['limited']);
        $this->assertSame('daily', $result['window']);
        $this->assertSame(2, $result['limit']);
        $this->assertSame(2, $result['used']);
    }

    public function test_evaluate_enforces_weekly_limit_when_daily_has_headroom(): void {
        set_config('nonbyolimitdaily', 10, 'local_aitokenvault');
        set_config('nonbyolimitweekly', 3, 'local_aitokenvault');

        $calls = 0;
        nonbyo_usage_limiter::set_test_usage_counter_resolver(
            function(int $userid, int $since, int $until) use (&$calls): int {
                $calls++;
                return $calls === 1 ? 1 : 3;
            }
        );

        $result = nonbyo_usage_limiter::evaluate(10);
        $this->assertTrue($result['limited']);
        $this->assertSame('weekly', $result['window']);
        $this->assertSame(3, $result['limit']);
        $this->assertSame(3, $result['used']);
    }
}
