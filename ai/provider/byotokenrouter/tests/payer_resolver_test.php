<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests for payer_resolver.
 *
 * @package    aiprovider_byotokenrouter
 * @covers     \aiprovider_byotokenrouter\payer_resolver
 */
class payer_resolver_test extends \advanced_testcase {
    /**
     * @dataProvider payer_provider
     */
    public function test_resolve_payer(?string $configuredpayer, ?string $credentialsource, string $expected): void {
        $this->assertSame($expected, payer_resolver::resolve($configuredpayer, $credentialsource));
    }

    public static function payer_provider(): array {
        return [
            'explicit user wins' => ['user', 'system', 'user'],
            'explicit system wins' => ['system', 'user', 'system'],
            'user source fallback' => ['', 'user', 'user'],
            'system source fallback' => ['', 'system', 'system'],
            'unknown config falls back to source' => ['invalid', 'user', 'user'],
            'unknown source defaults to system' => ['', 'other', 'system'],
        ];
    }
}
