<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

/**
 * Resolves payer attribution for provider requests.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class payer_resolver {
    /**
     * Resolve payer from explicit configuration and runtime credential source.
     *
     * @param string|null $configuredpayer Explicit configured payer.
     * @param string|null $credentialsource Runtime credential source.
     * @return string
     */
    public static function resolve(?string $configuredpayer, ?string $credentialsource): string {
        $configuredpayer = trim((string) $configuredpayer);
        if ($configuredpayer === 'user' || $configuredpayer === 'system') {
            return $configuredpayer;
        }

        return trim((string) $credentialsource) === 'user' ? 'user' : 'system';
    }
}
