<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

use Psr\Http\Message\RequestInterface;

/**
 * Moodle AI provider that routes requests to BYO or system credentials.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider extends \core_ai\provider {
    /**
     * Return the actions currently exposed by this provider.
     *
     * @return array
     */
    public static function get_action_list(): array {
        $actions = [
            \core_ai\aiactions\generate_text::class,
            \core_ai\aiactions\summarise_text::class,
        ];

        if (class_exists(\core_ai\aiactions\explain_text::class)) {
            $actions[] = \core_ai\aiactions\explain_text::class;
        }

        return $actions;
    }

    #[\Override]
    public function add_authentication_headers(RequestInterface $request): RequestInterface {
        $credentials = helper::resolve_runtime_credentials($this->config ?? []);
        $token = $credentials['token'];

        if ($token === '') {
            return $request;
        }

        return $request->withAddedHeader('Authorization', 'Bearer ' . $token);
    }

    /**
     * Resolve endpoint URL for the active credential source.
     *
     * @return string
     */
    public function get_runtime_endpoint(): string {
        $credentials = helper::resolve_runtime_credentials($this->config ?? []);
        return $credentials['endpoint'];
    }

    #[\Override]
    public static function get_action_settings(string $action, array $customdata = []): bool {
        return false;
    }

    #[\Override]
    public static function get_action_setting_defaults(string $action): array {
        return [];
    }

    /**
     * Report whether the provider instance has enough configuration to run.
     *
     * @return bool
     */
    public function is_provider_configured(): bool {
        return helper::has_minimum_configuration($this->config ?? []);
    }
}
