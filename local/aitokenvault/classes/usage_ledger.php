<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Writes payer-aware usage entries.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class usage_ledger {
    /**
     * Store one usage row unless the request id already exists.
     *
     * @param array $data Ledger fields.
     * @return bool True when record inserted, false when skipped.
     */
    public static function record_once(array $data): bool {
        $requestid = self::nullable_string($data['requestid'] ?? null);
        if ($requestid !== null && self::has_requestid($requestid)) {
            return false;
        }

        self::record($data);
        return true;
    }

    /**
     * Store one usage row.
     *
     * @param array $data Ledger fields.
     * @return void
     */
    public static function record(array $data): void {
        global $DB;

        $record = (object) [
            'timecreated' => time(),
            'userid' => self::nullable_int($data['userid'] ?? null),
            'originatoruserid' => self::nullable_int($data['originatoruserid'] ?? null),
            'payer' => (string) ($data['payer'] ?? 'system'),
            'executionmode' => (string) ($data['executionmode'] ?? 'interactive'),
            'providerinstanceid' => self::nullable_int($data['providerinstanceid'] ?? null),
            'providerfamily' => (string) ($data['providerfamily'] ?? 'openai'),
            'action' => (string) ($data['action'] ?? ''),
            'placement' => self::nullable_string($data['placement'] ?? null),
            'contextid' => self::nullable_int($data['contextid'] ?? null),
            'modelname' => self::nullable_string($data['modelname'] ?? null),
            'requesttokens' => (int) ($data['requesttokens'] ?? 0),
            'responsetokens' => (int) ($data['responsetokens'] ?? 0),
            'totaltokens' => (int) ($data['totaltokens'] ?? 0),
            'estimatedcost' => (float) ($data['estimatedcost'] ?? 0),
            'status' => (string) ($data['status'] ?? 'failed'),
            'errortype' => self::nullable_string($data['errortype'] ?? null),
            'errorcode' => self::nullable_string($data['errorcode'] ?? null),
            'requestid' => self::nullable_string($data['requestid'] ?? null),
        ];

        $DB->insert_record('local_aitokenvault_usage', $record);
    }

    /**
     * Check if a request id is already present in the ledger.
     *
     * @param string $requestid Request id.
     * @return bool
     */
    public static function has_requestid(string $requestid): bool {
        global $DB;

        $requestid = trim($requestid);
        if ($requestid === '') {
            return false;
        }

        return $DB->record_exists('local_aitokenvault_usage', ['requestid' => $requestid]);
    }

    /**
     * Normalize nullable integer values.
     *
     * @param mixed $value Raw value.
     * @return int|null
     */
    private static function nullable_int(mixed $value): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    /**
     * Normalize nullable text values.
     *
     * @param mixed $value Raw value.
     * @return string|null
     */
    private static function nullable_string(mixed $value): ?string {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
