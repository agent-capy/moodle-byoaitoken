<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Access policy checks for AI execution.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class access_policy {
    /** @var null|callable */
    private static $testcapabilityresolver = null;

    /**
     * Configure test resolver for capability checks.
     *
     * @param callable|null $capabilityresolver Resolver with signature fn(int $userid, ?int $contextid): bool.
     * @return void
     */
    public static function set_test_capability_resolver(?callable $capabilityresolver = null): void {
        self::$testcapabilityresolver = $capabilityresolver;
    }

    /**
     * Reset test resolver.
     *
     * @return void
     */
    public static function reset_test_capability_resolver(): void {
        self::$testcapabilityresolver = null;
    }

    /**
     * Return true when the given user is allowed to run AI requests.
     *
     * @param int $userid User id.
     * @param int|null $contextid Optional request context id.
     * @return bool
     */
    public static function can_user_use_ai(int $userid, ?int $contextid = null): bool {
        if ($userid <= 0) {
            return true;
        }

        if (!self::is_restriction_enabled()) {
            return true;
        }

        if (self::$testcapabilityresolver) {
            return (bool) (self::$testcapabilityresolver)($userid, $contextid);
        }

        if (!function_exists('has_capability') || !class_exists(\context_system::class)) {
            return true;
        }

        $context = self::resolve_context($contextid);
        return has_capability('local/aitokenvault:useai', $context, $userid);
    }

    /**
     * Resolve capability context.
     *
     * @param int|null $contextid Optional context id.
     * @return \context
     */
    private static function resolve_context(?int $contextid): \context {
        $contextid = (int) ($contextid ?? 0);
        if ($contextid > 0 && class_exists(\context::class)) {
            try {
                return \context::instance_by_id($contextid);
            } catch (\Throwable $e) {
                // Fall back to system context when the provided context id is invalid.
            }
        }

        return \context_system::instance();
    }

    /**
     * Check whether capability-based student restriction is enabled.
     *
     * @return bool
     */
    private static function is_restriction_enabled(): bool {
        return (bool) ((int) get_config('local_aitokenvault', 'restrictstudentai'));
    }
}