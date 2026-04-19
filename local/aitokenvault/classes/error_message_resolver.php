<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Builds safe user-facing messages from classified errors.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class error_message_resolver {
    /**
     * Resolve user-facing message and hint for an error type.
     *
     * @param string $errortype Classified error type.
     * @param string $rawmessage Optional provider/raw message.
     * @return array{message:string,hint:string}
     */
    public static function resolve(string $errortype, string $rawmessage = ''): array {
        $errortype = trim($errortype);
        $safe = self::sanitize_raw_message($rawmessage);

        $map = match ($errortype) {
            'policy_required' => [
                'message' => get_string('error:user:policyrequired', 'local_aitokenvault'),
                'hint' => get_string('error:hint:policyrequired', 'local_aitokenvault'),
            ],
            'capability_required' => [
                'message' => get_string('error:user:capabilityrequired', 'local_aitokenvault'),
                'hint' => get_string('error:hint:capabilityrequired', 'local_aitokenvault'),
            ],
            'non_byo_usage_limit_exceeded' => [
                'message' => get_string('error:user:nonbyousagelimit', 'local_aitokenvault'),
                'hint' => get_string('error:hint:nonbyousagelimit', 'local_aitokenvault'),
            ],
            'action_not_permitted' => [
                'message' => get_string('error:user:actionnotpermitted', 'local_aitokenvault'),
                'hint' => get_string('error:hint:actionnotpermitted', 'local_aitokenvault'),
            ],
            'system_fallback_not_permitted', 'system_token_missing', 'token_missing' => [
                'message' => get_string('error:user:tokenmissing', 'local_aitokenvault'),
                'hint' => get_string('error:hint:tokenmissing', 'local_aitokenvault'),
            ],
            'token_revoked' => [
                'message' => get_string('error:user:tokenrevoked', 'local_aitokenvault'),
                'hint' => get_string('error:hint:tokenrevoked', 'local_aitokenvault'),
            ],
            'provider_auth_failed' => [
                'message' => get_string('error:user:providerauthfailed', 'local_aitokenvault'),
                'hint' => get_string('error:hint:providerauthfailed', 'local_aitokenvault'),
            ],
            'endpoint_invalid' => [
                'message' => get_string('error:user:endpointinvalid', 'local_aitokenvault'),
                'hint' => get_string('error:hint:endpointinvalid', 'local_aitokenvault'),
            ],
            'model_mismatch' => [
                'message' => get_string('error:user:modelmismatch', 'local_aitokenvault'),
                'hint' => get_string('error:hint:modelmismatch', 'local_aitokenvault'),
            ],
            'quota_exceeded' => [
                'message' => get_string('error:user:quotaexceeded', 'local_aitokenvault'),
                'hint' => get_string('error:hint:quotaexceeded', 'local_aitokenvault'),
            ],
            'rate_limit' => [
                'message' => get_string('error:user:ratelimit', 'local_aitokenvault'),
                'hint' => get_string('error:hint:ratelimit', 'local_aitokenvault'),
            ],
            'provider_server_error' => [
                'message' => get_string('error:user:providerservererror', 'local_aitokenvault'),
                'hint' => get_string('error:hint:providerservererror', 'local_aitokenvault'),
            ],
            'network_error', 'request_exception' => [
                'message' => get_string('error:user:networkerror', 'local_aitokenvault'),
                'hint' => get_string('error:hint:networkerror', 'local_aitokenvault'),
            ],
            'invalid_payload', 'token_decrypt_failed' => [
                'message' => get_string('error:user:invalidpayload', 'local_aitokenvault'),
                'hint' => get_string('error:hint:invalidpayload', 'local_aitokenvault'),
            ],
            default => [
                'message' => get_string('error:user:unknown', 'local_aitokenvault'),
                'hint' => get_string('error:hint:unknown', 'local_aitokenvault'),
            ],
        };

        if ($safe !== '' && self::should_append_detail($errortype)) {
            $map['message'] .= ' (' . $safe . ')';
        }

        return $map;
    }

    /**
     * Sanitize sensitive data from provider or exception messages.
     *
     * @param string $message Raw message.
     * @return string
     */
    public static function sanitize_raw_message(string $message): string {
        $message = trim($message);
        if ($message === '') {
            return '';
        }

        $message = preg_replace('/(sk-[A-Za-z0-9_-]{8,})/', 'sk-***', $message) ?? $message;
        $message = preg_replace('/(bearer\s+)[A-Za-z0-9._-]+/i', '$1***', $message) ?? $message;
        $message = preg_replace('/("api[_-]?key"\s*:\s*")[^"]+(")/i', '$1***$2', $message) ?? $message;
        $message = preg_replace('/([A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,})/', '***@***', $message) ?? $message;

        return $message;
    }

    /**
     * Build compact admin diagnostics text.
     *
     * @param string $errortype Error type.
     * @param string $errorcode Error code.
     * @param bool $retryable Retryable flag.
     * @param string|null $requestid Request id.
     * @return string
     */
    public static function build_admin_diagnostics(
        string $errortype,
        string $errorcode,
        bool $retryable,
        ?string $requestid = null
    ): string {
        $parts = [
            'errortype=' . trim($errortype),
            'errorcode=' . trim($errorcode),
            'retryable=' . ($retryable ? 'yes' : 'no'),
        ];

        $requestid = trim((string) $requestid);
        if ($requestid !== '') {
            $parts[] = 'requestid=' . $requestid;
        }

        return implode(', ', $parts);
    }

    /**
     * Decide whether sanitized provider detail should be appended.
     *
     * @param string $errortype Classified error type.
     * @return bool
     */
    private static function should_append_detail(string $errortype): bool {
        return in_array($errortype, ['network_error', 'request_exception', 'provider_server_error', 'http_error'], true);
    }
}
