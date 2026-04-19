<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Classifies batch execution outcomes.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class batch_outcome {
    /** Overall status: success. */
    public const STATUS_SUCCESS = 'success';

    /** Overall status: partial success. */
    public const STATUS_PARTIAL = 'partial_success';

    /** Overall status: failed. */
    public const STATUS_FAILED = 'failed';

    /** Overall status: denied. */
    public const STATUS_DENIED = 'denied';

    /**
     * Summarise a list of individual request results.
     *
     * @param array $results Array of result arrays containing status.
     * @return array
     */
    public static function summarise(array $results): array {
        $summary = [
            'processed' => count($results),
            'successes' => 0,
            'failures' => 0,
            'denied' => 0,
            'status' => self::STATUS_SUCCESS,
        ];

        foreach ($results as $result) {
            $status = trim((string) ($result['status'] ?? ''));
            if ($status === 'success' || $status === 'fallback') {
                $summary['successes']++;
                continue;
            }

            if ($status === 'denied') {
                $summary['denied']++;
                continue;
            }

            $summary['failures']++;
        }

        $haswork = $summary['processed'] > 0;
        $hassuccess = $summary['successes'] > 0;
        $hasnonsuccess = ($summary['failures'] + $summary['denied']) > 0;

        if ($haswork && $hassuccess && $hasnonsuccess) {
            $summary['status'] = self::STATUS_PARTIAL;
        } else if ($summary['failures'] > 0 && !$hassuccess) {
            $summary['status'] = self::STATUS_FAILED;
        } else if ($summary['denied'] > 0 && !$hassuccess && $summary['failures'] === 0) {
            $summary['status'] = self::STATUS_DENIED;
        }

        return $summary;
    }
}
