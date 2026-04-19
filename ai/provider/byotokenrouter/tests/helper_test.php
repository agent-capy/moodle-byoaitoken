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
 * Tests for runtime token helper.
 *
 * @package    aiprovider_byotokenrouter
 * @covers     \aiprovider_byotokenrouter\helper
 */
class helper_test extends \advanced_testcase {
    protected function tearDown(): void {
        helper::reset_test_resolvers();
        parent::tearDown();
    }

    public function test_resolve_runtime_credentials_prefers_user_token(): void {
        helper::set_test_resolvers(
            usercredentialsresolver: fn(int $userid) => [
                'token' => 'user-token',
                'source' => 'user',
                'endpoint' => 'https://user.example.invalid/v1',
            ],
            fallbackresolver: fn(array $config) => true
        );

        $result = helper::resolve_runtime_credentials([
            'allowfallback' => 1,
            'systemtoken' => 'system-token',
            'systemendpoint' => 'https://system.example.invalid/v1',
        ], 7);

        $this->assertSame('user-token', $result['token']);
        $this->assertSame('user', $result['source']);
        $this->assertSame('https://user.example.invalid/v1', $result['endpoint']);
    }

    public function test_resolve_runtime_credentials_uses_system_fallback_when_permitted(): void {
        helper::set_test_resolvers(
            usercredentialsresolver: fn(int $userid) => [
                'token' => '',
                'source' => '',
                'endpoint' => '',
            ],
            fallbackresolver: fn(array $config) => true
        );

        $result = helper::resolve_runtime_credentials([
            'allowfallback' => 1,
            'systemtoken' => 'system-token',
            'systemendpoint' => 'https://system.example.invalid/v1',
        ], 7);

        $this->assertSame('system-token', $result['token']);
        $this->assertSame('system', $result['source']);
        $this->assertSame('https://system.example.invalid/v1', $result['endpoint']);
    }

    public function test_resolve_runtime_credentials_returns_empty_when_fallback_not_permitted(): void {
        helper::set_test_resolvers(
            usercredentialsresolver: fn(int $userid) => [
                'token' => '',
                'source' => '',
                'endpoint' => '',
            ],
            fallbackresolver: fn(array $config) => false
        );

        $result = helper::resolve_runtime_credentials([
            'allowfallback' => 1,
            'systemtoken' => 'system-token',
        ], 7);

        $this->assertSame('', $result['token']);
        $this->assertSame('', $result['source']);
    }

    public function test_resolve_runtime_credentials_detailed_marks_system_fallback_not_permitted(): void {
        helper::set_test_resolvers(
            usercredentialsresolver: fn(int $userid) => [
                'token' => '',
                'source' => '',
                'endpoint' => '',
            ],
            fallbackresolver: fn(array $config) => false
        );

        $result = helper::resolve_runtime_credentials_detailed([
            'allowfallback' => 0,
            'systemtoken' => 'system-token',
        ], 7);

        $this->assertSame('', $result['token']);
        $this->assertSame('system_fallback_not_permitted', $result['reason']);
    }

    public function test_resolve_runtime_credentials_returns_empty_when_fallback_allowed_but_system_token_missing(): void {
        helper::set_test_resolvers(
            usercredentialsresolver: fn(int $userid) => [
                'token' => '',
                'source' => '',
                'endpoint' => '',
            ],
            fallbackresolver: fn(array $config) => true
        );

        $result = helper::resolve_runtime_credentials([
            'allowfallback' => 1,
            'systemtoken' => '',
            'systemendpoint' => 'https://system.example.invalid/v1',
        ], 7);

        $this->assertSame('', $result['token']);
        $this->assertSame('', $result['source']);
        $this->assertSame('', $result['endpoint']);
    }
}
