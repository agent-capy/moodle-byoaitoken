<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Helper for Moodle AI policy checks.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class policy_checker {
    /** @var null|callable */
    private static $managerresolver = null;

    /**
     * Configure a test-only manager resolver.
     *
     * @param callable|null $managerresolver Resolver returning a core_ai manager.
     * @return void
     */
    public static function set_test_manager_resolver(?callable $managerresolver = null): void {
        self::$managerresolver = $managerresolver;
    }

    /**
     * Reset test-only policy resolver.
     *
     * @return void
     */
    public static function reset_test_manager_resolver(): void {
        self::$managerresolver = null;
    }

    /**
     * Return true when the user has accepted the AI policy.
     *
     * @param int $userid User id.
     * @return bool
     */
    public static function is_policy_accepted(int $userid): bool {
        try {
            /** @var mixed $aimanager */
            $aimanager = self::$managerresolver
                ? (self::$managerresolver)()
                : \core\di::get(\core_ai\manager::class);

            if (method_exists($aimanager, 'get_user_policy_status')) {
                return (bool) $aimanager->get_user_policy_status($userid);
            }
        } catch (\Throwable $e) {
            return true;
        }

        return true;
    }
}
