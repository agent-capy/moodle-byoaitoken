<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Enforces non-BYO user usage limits for system-token executions.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class nonbyo_usage_limiter {
    /** @var null|callable */
    private static $testusagecounterresolver = null;

    /**
     * Configure a test usage counter resolver.
     *
     * Signature: fn(int $userid, int $since, int $until): int
     *
     * @param callable|null $usagecounterresolver Resolver.
     * @return void
     */
    public static function set_test_usage_counter_resolver(?callable $usagecounterresolver = null): void {
        self::$testusagecounterresolver = $usagecounterresolver;
    }

    /**
     * Reset test usage counter resolver.
     *
     * @return void
     */
    public static function reset_test_usage_counter_resolver(): void {
        self::$testusagecounterresolver = null;
    }

    /**
     * Return limit evaluation for a non-BYO user.
     *
     * @param int $userid User id.
     * @return array{limited:bool,window:string,limit:int,used:int}
     */
    public static function evaluate(int $userid): array {
        $result = [
            'limited' => false,
            'window' => '',
            'limit' => 0,
            'used' => 0,
        ];

        if ($userid <= 0) {
            return $result;
        }

        $now = time();
        $windows = [
            'daily' => [
                'limit' => self::get_limit('nonbyolimitdaily'),
                'since' => $now - DAYSECS,
            ],
            'weekly' => [
                'limit' => self::get_limit('nonbyolimitweekly'),
                'since' => $now - WEEKSECS,
            ],
            'monthly' => [
                'limit' => self::get_limit('nonbyolimitmonthly'),
                'since' => (int) strtotime(date('Y-m-01 00:00:00', $now)),
            ],
        ];

        foreach ($windows as $window => $config) {
            $limit = (int) $config['limit'];
            if ($limit <= 0) {
                continue;
            }

            $used = self::count_nonbyo_usage($userid, (int) $config['since'], $now);
            if ($used >= $limit) {
                return [
                    'limited' => true,
                    'window' => $window,
                    'limit' => $limit,
                    'used' => $used,
                ];
            }
        }

        return $result;
    }

    /**
     * Return one configured limit value.
     *
     * @param string $name Config key.
     * @return int
     */
    private static function get_limit(string $name): int {
        return max(0, (int) get_config('local_aitokenvault', $name));
    }

    /**
     * Count non-BYO (system payer) successful requests in the interval.
     *
     * @param int $userid User id.
     * @param int $since Since timestamp (inclusive).
     * @param int $until Until timestamp (inclusive).
     * @return int
     */
    private static function count_nonbyo_usage(int $userid, int $since, int $until): int {
        if (self::$testusagecounterresolver) {
            return (int) (self::$testusagecounterresolver)($userid, $since, $until);
        }

        global $DB;

        $sql = 'originatoruserid = :userid
                AND payer = :payer
                AND status IN (:statusfallback, :statussuccess)
                AND timecreated >= :since
                AND timecreated <= :until';

        return (int) $DB->count_records_select('local_aitokenvault_usage', $sql, [
            'userid' => $userid,
            'payer' => 'system',
            'statusfallback' => 'fallback',
            'statussuccess' => 'success',
            'since' => $since,
            'until' => $until,
        ]);
    }
}
