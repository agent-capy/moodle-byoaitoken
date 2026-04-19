<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Classifies provider failures into stable internal error types.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class error_classifier {
    /**
     * Classify an HTTP failure.
     *
     * @param int $statuscode HTTP status.
     * @param string $message Provider message.
    * @return array{errortype:string,errorcode:string,retryable:bool}
     */
    public static function classify_http_error(int $statuscode, string $message = ''): array {
        $message = trim($message);
        $normalized = \core_text::strtolower($message);

        if ($statuscode === 429) {
            if (self::contains_any($normalized, ['quota', 'insufficient_quota', 'billing', 'credit'])) {
                return ['errortype' => 'quota_exceeded', 'errorcode' => 'quota_exceeded', 'retryable' => false];
            }

            return ['errortype' => 'rate_limit', 'errorcode' => 'rate_limit', 'retryable' => true];
        }

        if ($statuscode === 401 || $statuscode === 403) {
            if (self::contains_any($normalized, ['revoked', 'expired', 'deactivated', 'invalid api key', 'invalid_api_key'])) {
                return ['errortype' => 'token_revoked', 'errorcode' => 'token_revoked', 'retryable' => false];
            }

            return ['errortype' => 'provider_auth_failed', 'errorcode' => 'provider_auth_failed', 'retryable' => false];
        }

        if ($statuscode === 404 && self::contains_any($normalized, ['endpoint', 'route', 'url', 'not found'])) {
            return ['errortype' => 'endpoint_invalid', 'errorcode' => 'endpoint_invalid', 'retryable' => false];
        }

        if (in_array($statuscode, [400, 404, 422], true) && self::contains_any($normalized, ['model', 'does not exist', 'unsupported model'])) {
            return ['errortype' => 'model_mismatch', 'errorcode' => 'model_mismatch', 'retryable' => false];
        }

        if ($statuscode >= 500) {
            return ['errortype' => 'provider_server_error', 'errorcode' => 'provider_server_error', 'retryable' => true];
        }

        return ['errortype' => 'http_error', 'errorcode' => (string) $statuscode, 'retryable' => false];
    }

    /**
     * Classify a non-HTTP local failure.
     *
     * @param string $reason Internal reason code.
     * @return array{errortype:string,errorcode:string,retryable:bool}
     */
    public static function classify_local_error(string $reason): array {
        $reason = trim($reason);

        return match ($reason) {
            'system_fallback_not_permitted' => ['errortype' => 'system_fallback_not_permitted', 'errorcode' => 'system_fallback_not_permitted', 'retryable' => false],
            'system_token_missing' => ['errortype' => 'system_token_missing', 'errorcode' => 'system_token_missing', 'retryable' => false],
            'invalid_action', 'action_not_permitted' => ['errortype' => 'action_not_permitted', 'errorcode' => 'action_not_permitted', 'retryable' => false],
            'policy_required' => ['errortype' => 'policy_required', 'errorcode' => 'policy_required', 'retryable' => false],
            'capability_required' => ['errortype' => 'capability_required', 'errorcode' => 'capability_required', 'retryable' => false],
            'non_byo_usage_limit_exceeded' => ['errortype' => 'non_byo_usage_limit_exceeded', 'errorcode' => 'non_byo_usage_limit_exceeded', 'retryable' => false],
            'invalid_payload', 'prompt_missing', 'originator_missing' => ['errortype' => 'invalid_payload', 'errorcode' => 'invalid_payload', 'retryable' => false],
            'token_missing' => ['errortype' => 'token_missing', 'errorcode' => 'token_missing', 'retryable' => false],
            'token_decrypt_failed' => ['errortype' => 'token_decrypt_failed', 'errorcode' => 'token_decrypt_failed', 'retryable' => false],
            'network_error' => ['errortype' => 'network_error', 'errorcode' => 'network_error', 'retryable' => true],
            default => ['errortype' => 'unknown_error', 'errorcode' => $reason !== '' ? $reason : 'unknown_error', 'retryable' => false],
        };
    }

    /**
     * Check whether message contains any substring.
     *
     * @param string $message Normalized message.
     * @param array $needles Candidate needles.
     * @return bool
     */
    private static function contains_any(string $message, array $needles): bool {
        foreach ($needles as $needle) {
            if ($needle !== '' && str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }
}
