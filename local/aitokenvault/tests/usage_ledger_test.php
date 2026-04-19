<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\usage_ledger;

/**
 * Tests for usage_ledger.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\usage_ledger
 */
class usage_ledger_test extends \advanced_testcase {
    public function test_record_once_inserts_new_requestid(): void {
        global $DB;

        $this->resetAfterTest();

        $inserted = usage_ledger::record_once([
            'payer' => 'user',
            'executionmode' => 'adhoc',
            'providerfamily' => 'openai',
            'action' => 'generate_text',
            'status' => 'success',
            'requestid' => 'ledger-1',
        ]);

        $this->assertTrue($inserted);
        $this->assertTrue($DB->record_exists('local_aitokenvault_usage', ['requestid' => 'ledger-1']));
    }

    public function test_record_once_skips_duplicate_requestid(): void {
        global $DB;

        $this->resetAfterTest();

        usage_ledger::record_once([
            'payer' => 'user',
            'executionmode' => 'adhoc',
            'providerfamily' => 'openai',
            'action' => 'generate_text',
            'status' => 'success',
            'requestid' => 'ledger-2',
        ]);

        $inserted = usage_ledger::record_once([
            'payer' => 'user',
            'executionmode' => 'adhoc',
            'providerfamily' => 'openai',
            'action' => 'generate_text',
            'status' => 'success',
            'requestid' => 'ledger-2',
        ]);

        $this->assertFalse($inserted);
        $this->assertSame(1, $DB->count_records('local_aitokenvault_usage', ['requestid' => 'ledger-2']));
    }
}
