<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\action_policy;

/**
 * Tests for action_policy.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\action_policy
 */
class action_policy_test extends \advanced_testcase {
    /**
     * @dataProvider policy_provider
     */
    public function test_is_action_permitted(?string $placement, ?string $action, bool $expected): void {
        $this->assertSame($expected, action_policy::is_action_permitted($placement, $action));
    }

    public static function policy_provider(): array {
        return [
            'unknown placement passes through' => ['customplacement', 'generate_text', true],
            'empty placement passes through' => ['', 'summarise_text', true],
            'editor generate allowed' => ['editor', 'generate_text', true],
            'editor summarise denied' => ['editor', 'summarise_text', false],
            'courseassist summarise allowed' => ['courseassist', 'summarise_text', true],
            'courseassist explain allowed' => ['aiplacement_courseassist', 'explain_text', true],
            'courseassist generate denied' => ['courseassist', 'generate_text', false],
        ];
    }

    public function test_normalise_placement_aliases(): void {
        $this->assertSame('editor', action_policy::normalise_placement('aiplacement_editor'));
        $this->assertSame('courseassist', action_policy::normalise_placement('aiplacement_courseassist'));
    }
}
