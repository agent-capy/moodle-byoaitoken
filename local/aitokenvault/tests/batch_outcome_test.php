<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\batch_outcome;

/**
 * Tests for batch_outcome.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\batch_outcome
 */
class batch_outcome_test extends \advanced_testcase {
    public function test_summarise_returns_success_for_empty_batch(): void {
        $summary = batch_outcome::summarise([]);

        $this->assertSame(batch_outcome::STATUS_SUCCESS, $summary['status']);
        $this->assertSame(0, $summary['processed']);
    }

    public function test_summarise_returns_partial_when_mixed_results(): void {
        $summary = batch_outcome::summarise([
            ['status' => 'success'],
            ['status' => 'failed'],
            ['status' => 'denied'],
        ]);

        $this->assertSame(batch_outcome::STATUS_PARTIAL, $summary['status']);
        $this->assertSame(1, $summary['successes']);
        $this->assertSame(1, $summary['failures']);
        $this->assertSame(1, $summary['denied']);
    }

    public function test_summarise_returns_failed_when_all_fail(): void {
        $summary = batch_outcome::summarise([
            ['status' => 'failed'],
            ['status' => 'failed'],
        ]);

        $this->assertSame(batch_outcome::STATUS_FAILED, $summary['status']);
    }

    public function test_summarise_returns_denied_when_all_denied(): void {
        $summary = batch_outcome::summarise([
            ['status' => 'denied'],
            ['status' => 'denied'],
        ]);

        $this->assertSame(batch_outcome::STATUS_DENIED, $summary['status']);
    }
}
