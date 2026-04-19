<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

/**
 * Placement-aware action restrictions.
 *
 * Enforcement is only applied when a known placement identifier is supplied.
 * This avoids breaking generic provider calls that do not pass placement.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class action_policy {
    /**
     * Return true when the action is permitted for the given placement.
     *
     * @param string|null $placement Placement identifier.
     * @param string|null $requestedaction Action short name.
     * @return bool
     */
    public static function is_action_permitted(?string $placement, ?string $requestedaction): bool {
        $placement = self::normalise_placement($placement);
        $requestedaction = trim((string) $requestedaction);

        if ($placement === '' || $requestedaction === '') {
            return true;
        }

        return match ($placement) {
            'editor' => in_array($requestedaction, ['generate_text'], true),
            'courseassist' => in_array($requestedaction, ['summarise_text', 'explain_text'], true),
            default => true,
        };
    }

    /**
     * Normalize placement names from expected Moodle plugin identifiers.
     *
     * @param string|null $placement Raw placement value.
     * @return string
     */
    public static function normalise_placement(?string $placement): string {
        $placement = trim((string) $placement);
        return match ($placement) {
            'aiplacement_editor', 'editor' => 'editor',
            'aiplacement_courseassist', 'courseassist' => 'courseassist',
            default => $placement,
        };
    }
}
