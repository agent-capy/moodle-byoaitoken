<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\tests;

defined('MOODLE_INTERNAL') || die();

use local_aitokenvault\error_classifier;

/**
 * Tests for error_classifier.
 *
 * @package    local_aitokenvault
 * @covers     \local_aitokenvault\error_classifier
 */
class error_classifier_test extends \advanced_testcase {
    /**
     * @dataProvider classification_provider
     */
    public function test_classify_http_error(int $statuscode, string $message, string $errortype, string $errorcode, bool $retryable): void {
        $result = error_classifier::classify_http_error($statuscode, $message);

        $this->assertSame($errortype, $result['errortype']);
        $this->assertSame($errorcode, $result['errorcode']);
        $this->assertSame($retryable, $result['retryable']);
    }

    public static function classification_provider(): array {
        return [
            'rate limit' => [429, 'Rate limit reached for requests', 'rate_limit', 'rate_limit', true],
            'quota exceeded' => [429, 'insufficient_quota: billing hard limit reached', 'quota_exceeded', 'quota_exceeded', false],
            'token revoked' => [401, 'This API key has been revoked', 'token_revoked', 'token_revoked', false],
            'provider auth failed' => [403, 'Forbidden', 'provider_auth_failed', 'provider_auth_failed', false],
            'endpoint invalid' => [404, 'Endpoint URL not found', 'endpoint_invalid', 'endpoint_invalid', false],
            'model mismatch bad request' => [400, 'The model does not exist', 'model_mismatch', 'model_mismatch', false],
            'model mismatch not found' => [404, 'Unsupported model requested', 'model_mismatch', 'model_mismatch', false],
            'provider server error' => [502, 'Bad gateway', 'provider_server_error', 'provider_server_error', true],
            'fallback generic' => [418, 'Teapot', 'http_error', '418', false],
        ];
    }

    /**
     * @dataProvider local_classification_provider
     */
    public function test_classify_local_error(string $reason, string $errortype, string $errorcode, bool $retryable): void {
        $result = error_classifier::classify_local_error($reason);

        $this->assertSame($errortype, $result['errortype']);
        $this->assertSame($errorcode, $result['errorcode']);
        $this->assertSame($retryable, $result['retryable']);
    }

    public static function local_classification_provider(): array {
        return [
            'system fallback not permitted' => ['system_fallback_not_permitted', 'system_fallback_not_permitted', 'system_fallback_not_permitted', false],
            'action not permitted' => ['action_not_permitted', 'action_not_permitted', 'action_not_permitted', false],
            'capability required' => ['capability_required', 'capability_required', 'capability_required', false],
            'non-byo usage limit exceeded' => ['non_byo_usage_limit_exceeded', 'non_byo_usage_limit_exceeded', 'non_byo_usage_limit_exceeded', false],
            'invalid payload' => ['prompt_missing', 'invalid_payload', 'invalid_payload', false],
            'network error retryable' => ['network_error', 'network_error', 'network_error', true],
        ];
    }
}
