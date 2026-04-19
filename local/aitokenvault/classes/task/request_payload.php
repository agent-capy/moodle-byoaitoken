<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault\task;

/**
 * Normalises task custom data for AI requests.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_payload {
    /**
     * Build a safe payload for adhoc custom data.
     *
     * @param array $data Incoming payload.
     * @return array
     */
    public static function from_array(array $data): array {
        $payload = [
            'originatoruserid' => self::int_or_null($data['originatoruserid'] ?? null),
            'requestedaction' => self::text_or_null($data['requestedaction'] ?? null),
            'placement' => self::text_or_null($data['placement'] ?? null),
            'contextid' => self::int_or_null($data['contextid'] ?? null),
            'payer' => self::normalise_payer($data['payer'] ?? null),
            'providerinstanceid' => self::int_or_null($data['providerinstanceid'] ?? null),
            'requestmeta' => self::json_meta($data['requestmeta'] ?? null),
            'executionmode' => self::normalise_execution_mode($data['executionmode'] ?? 'adhoc'),
        ];

        $payload['requestid'] = self::normalise_request_id($data['requestid'] ?? null);
        if ($payload['requestid'] === null) {
            $payload['requestid'] = self::build_request_id($payload);
        }

        // Explicitly refuse token material in task payloads.
        unset($data['token'], $data['apitoken'], $data['systemtoken']);

        return $payload;
    }

    /**
     * Normalize payer value.
     *
     * @param mixed $value Raw value.
     * @return string
     */
    private static function normalise_payer(mixed $value): string {
        $value = trim((string) $value);
        return ($value === 'user' || $value === 'system') ? $value : 'user';
    }

    /**
     * Normalize execution mode.
     *
     * @param mixed $value Raw value.
     * @return string
     */
    private static function normalise_execution_mode(mixed $value): string {
        $value = trim((string) $value);
        if (in_array($value, ['interactive', 'adhoc', 'scheduled'], true)) {
            return $value;
        }

        return 'adhoc';
    }

    /**
     * Normalize nullable int.
     *
     * @param mixed $value Raw value.
     * @return int|null
     */
    private static function int_or_null(mixed $value): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        $value = (int) $value;
        return $value > 0 ? $value : null;
    }

    /**
     * Normalize nullable text.
     *
     * @param mixed $value Raw value.
     * @return string|null
     */
    private static function text_or_null(mixed $value): ?string {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }

    /**
     * Normalize metadata as JSON-serializable array.
     *
     * @param mixed $value Raw value.
     * @return array
     */
    private static function json_meta(mixed $value): array {
        if (is_array($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }

            return ['raw' => $value];
        }

        return [];
    }

    /**
     * Normalize optional request identifier.
     *
     * @param mixed $value Raw value.
     * @return string|null
     */
    private static function normalise_request_id(mixed $value): ?string {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        return preg_replace('/[^a-zA-Z0-9:_-]/', '_', $value);
    }

    /**
     * Build a deterministic request identifier for retry-safe queueing.
     *
     * @param array $payload Normalized payload.
     * @return string
     */
    private static function build_request_id(array $payload): string {
        $fingerprint = [
            'originatoruserid' => $payload['originatoruserid'] ?? null,
            'requestedaction' => $payload['requestedaction'] ?? null,
            'placement' => $payload['placement'] ?? null,
            'contextid' => $payload['contextid'] ?? null,
            'payer' => $payload['payer'] ?? null,
            'providerinstanceid' => $payload['providerinstanceid'] ?? null,
            'requestmeta' => $payload['requestmeta'] ?? [],
        ];

        return 'adhoc_' . substr(hash('sha256', json_encode($fingerprint)), 0, 24);
    }
}
