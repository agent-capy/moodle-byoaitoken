<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Repository facade for token records.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class token_repository {
    /** Token status: active. */
    public const STATUS_ACTIVE = 'active';

    /** Token status: invalid. */
    public const STATUS_INVALID = 'invalid';

    /** Token status: revoked. */
    public const STATUS_REVOKED = 'revoked';

    /** Token status: untested. */
    public const STATUS_UNTESTED = 'untested';

    /**
     * Return a token row for the given user and provider family.
     *
     * @param int $userid User id.
     * @param string $providerfamily Provider family.
     * @return \stdClass|null
     */
    public static function get_user_token_record(int $userid, string $providerfamily = 'openai'): ?\stdClass {
        global $DB;

        $record = $DB->get_record('local_aitokenvault_tokens', [
            'userid' => $userid,
            'providerfamily' => $providerfamily,
        ]);

        return $record ?: null;
    }

    /**
     * Insert or update a user token record.
     *
     * @param int $userid User id.
     * @param array $data Form data.
     * @return \stdClass
     */
    public static function save_user_token_record(int $userid, array $data): \stdClass {
        global $DB;

        $providerfamily = trim((string) ($data['providerfamily'] ?? 'openai'));
        $existing = self::get_user_token_record($userid, $providerfamily);
        $token = trim((string) ($data['apitoken'] ?? ''));
        $now = time();

        if ($token === '' && !$existing) {
            throw new \moodle_exception('err:tokenrequired', 'local_aitokenvault');
        }

        $record = (object) [
            'userid' => $userid,
            'providerfamily' => $providerfamily,
            'endpointurl' => self::normalise_optional_text($data['endpointurl'] ?? ''),
            'organizationid' => self::normalise_optional_text($data['organizationid'] ?? ''),
            'projectid' => self::normalise_optional_text($data['projectid'] ?? ''),
            'status' => $existing->status ?? self::STATUS_UNTESTED,
            'lastvalidatedat' => $existing->lastvalidatedat ?? null,
            'lastvalidationresult' => $existing->lastvalidationresult ?? null,
            'timemodified' => $now,
        ];

        if ($token !== '') {
            $record->tokenenc = crypto::encrypt_token($token);
            $record->tokenfingerprint = self::fingerprint_token($token);
            $record->status = self::STATUS_UNTESTED;
            $record->lastvalidatedat = null;
            $record->lastvalidationresult = null;
        } else {
            $record->tokenenc = $existing->tokenenc;
            $record->tokenfingerprint = $existing->tokenfingerprint;
        }

        if ($existing) {
            $record->id = $existing->id;
            $DB->update_record('local_aitokenvault_tokens', $record);
        } else {
            $record->timecreated = $now;
            $record->id = $DB->insert_record('local_aitokenvault_tokens', $record);
        }

        return $record;
    }

    /**
     * Delete a token record for a user/provider pair.
     *
     * @param int $userid User id.
     * @param string $providerfamily Provider family.
     * @return void
     */
    public static function delete_user_token_record(int $userid, string $providerfamily): void {
        global $DB;

        $DB->delete_records('local_aitokenvault_tokens', [
            'userid' => $userid,
            'providerfamily' => $providerfamily,
        ]);
    }

    /**
     * Return a decrypted token value for testing/runtime usage.
     *
     * @param int $userid User id.
     * @param string $providerfamily Provider family.
     * @return string|null
     */
    public static function get_user_token_plaintext(int $userid, string $providerfamily = 'openai'): ?string {
        $record = self::get_user_token_record($userid, $providerfamily);
        if (!$record || empty($record->tokenenc)) {
            return null;
        }

        return crypto::decrypt_token((string) $record->tokenenc);
    }

    /**
     * Persist validation result metadata.
     *
     * @param int $userid User id.
     * @param string $providerfamily Provider family.
     * @param bool $success True if validation succeeded.
     * @param string $result Validation summary.
     * @return void
     */
    public static function set_validation_result(
        int $userid,
        string $providerfamily,
        bool $success,
        string $result
    ): void {
        global $DB;

        $record = self::get_user_token_record($userid, $providerfamily);
        if (!$record) {
            return;
        }

        $record->status = $success ? self::STATUS_ACTIVE : self::STATUS_INVALID;
        $record->lastvalidatedat = time();
        $record->lastvalidationresult = trim($result);
        $record->timemodified = time();

        $DB->update_record('local_aitokenvault_tokens', $record);
    }

    /**
     * Return a UI-safe mask derived from the stored fingerprint.
     *
     * @param \stdClass|null $record Token record.
     * @return string
     */
    public static function mask_stored_token(?\stdClass $record): string {
        if (!$record || empty($record->tokenfingerprint)) {
            return '';
        }

        $lastfour = self::extract_last_four((string) $record->tokenfingerprint);
        if ($lastfour === '') {
            return '********';
        }

        return '********' . $lastfour;
    }

    /**
     * Build a summary array suitable for form defaults and display.
     *
     * @param \stdClass|null $record Token record.
     * @return array
     */
    public static function export_record_summary(?\stdClass $record): array {
        return [
            'providerfamily' => $record->providerfamily ?? 'openai',
            'endpointurl' => $record->endpointurl ?? '',
            'organizationid' => $record->organizationid ?? '',
            'projectid' => $record->projectid ?? '',
            'status' => $record->status ?? self::STATUS_UNTESTED,
            'lastvalidatedat' => $record->lastvalidatedat ?? 0,
            'lastvalidationresult' => $record->lastvalidationresult ?? '',
            'maskedtoken' => self::mask_stored_token($record),
        ];
    }

    /**
     * Return a token status summary when the current user is allowed to view it.
     *
     * Access policy:
     * - users can view their own summary
     * - viewing another user's summary requires local/aitokenvault:viewallusage
     *
     * @param int $targetuserid Target user id.
     * @param string $providerfamily Provider family.
     * @return array
     */
    public static function get_viewable_record_summary(int $targetuserid, string $providerfamily = 'openai'): array {
        global $USER;

        $targetuserid = (int) $targetuserid;
        if ($targetuserid <= 0) {
            return self::export_record_summary(null);
        }

        $viewerid = (int) ($USER->id ?? 0);
        if ($viewerid !== $targetuserid) {
            require_capability('local/aitokenvault:viewallusage', \context_system::instance());
        }

        $record = self::get_user_token_record($targetuserid, $providerfamily);
        return self::export_record_summary($record);
    }

    /**
     * Return a masked token representation safe for UI display.
     *
     * @param string|null $token Raw token.
     * @return string
     */
    public static function mask_token(?string $token): string {
        $token = trim((string) $token);
        if ($token === '') {
            return '';
        }

        if (\core_text::strlen($token) <= 8) {
            return str_repeat('*', \core_text::strlen($token));
        }

        return \core_text::substr($token, 0, 4)
            . str_repeat('*', \core_text::strlen($token) - 8)
            . \core_text::substr($token, -4);
    }

    /**
     * Create a stable fingerprint for duplicate detection and UI hints.
     *
     * The first four characters preserve the visible token suffix.
     * The remaining sixty characters are a SHA-256 digest prefix.
     *
     * @param string $token Raw token.
     * @return string
     */
    private static function fingerprint_token(string $token): string {
        $token = trim($token);
        $lastfour = \core_text::strlen($token) >= 4 ? \core_text::substr($token, -4) : $token;
        $digest = hash('sha256', $token);

        return str_pad($lastfour, 4, '_', STR_PAD_LEFT) . substr($digest, 0, 60);
    }

    /**
     * Extract the user-visible suffix from a stored fingerprint.
     *
     * @param string $fingerprint Fingerprint.
     * @return string
     */
    private static function extract_last_four(string $fingerprint): string {
        $lastfour = substr($fingerprint, 0, 4);
        return trim($lastfour, '_');
    }

    /**
     * Normalize an optional text field to null-or-string.
     *
     * @param mixed $value Incoming value.
     * @return string|null
     */
    private static function normalise_optional_text(mixed $value): ?string {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
