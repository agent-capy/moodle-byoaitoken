<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

/**
 * Compatibility helper for Moodle version checks.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class compat {
    /** Moodle 5.0 release version. */
    private const MOODLE_500_VERSION = 2025041400;

    /**
     * Check whether the current site is Moodle 5.0 or later.
     *
     * @return bool
     */
    public static function is_moodle_50_or_later(): bool {
        global $CFG;

        return !empty($CFG->version) && (int) $CFG->version >= self::MOODLE_500_VERSION;
    }
}
