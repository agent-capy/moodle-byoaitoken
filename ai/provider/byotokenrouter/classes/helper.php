<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

/**
 * Helper methods for runtime token resolution.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class helper {
    /** Runtime source: user token. */
    private const SOURCE_USER = 'user';

    /** Runtime source: system token. */
    private const SOURCE_SYSTEM = 'system';

    /** @var null|callable */
    private static $testusercredentialsresolver = null;

    /** @var null|callable */
    private static $testfallbackresolver = null;

    /** @var null|callable */
    private static $testruntimeuserresolver = null;

    /**
     * Set test resolvers.
     *
     * @param callable|null $usercredentialsresolver Resolver for user credentials.
     * @param callable|null $fallbackresolver Resolver for system fallback capability.
     * @param callable|null $runtimeuserresolver Resolver for runtime user id.
     * @return void
     */
    public static function set_test_resolvers(
        ?callable $usercredentialsresolver = null,
        ?callable $fallbackresolver = null,
        ?callable $runtimeuserresolver = null
    ): void {
        self::$testusercredentialsresolver = $usercredentialsresolver;
        self::$testfallbackresolver = $fallbackresolver;
        self::$testruntimeuserresolver = $runtimeuserresolver;
    }

    /**
     * Reset test resolvers.
     *
     * @return void
     */
    public static function reset_test_resolvers(): void {
        self::$testusercredentialsresolver = null;
        self::$testfallbackresolver = null;
        self::$testruntimeuserresolver = null;
    }

    /**
     * Resolve the token used for the current provider request.
     *
     * @param array $config Provider instance config.
     * @return string
     */
    public static function resolve_runtime_token(array $config, ?int $preferreduserid = null): string {
        $credentials = self::resolve_runtime_credentials($config, $preferreduserid);
        return $credentials['token'];
    }

    /**
     * Resolve runtime credentials and metadata.
     *
     * Resolution order:
     * 1. user token from local_aitokenvault
     * 2. provider system token when fallback is enabled and permitted
     *
     * @param array $config Provider instance config.
     * @param int|null $preferreduserid Preferred user id for token resolution.
     * @return array{token:string,source:string,endpoint:string}
     */
    public static function resolve_runtime_credentials(array $config, ?int $preferreduserid = null): array {
        $detailed = self::resolve_runtime_credentials_detailed($config, $preferreduserid);

        return [
            'token' => $detailed['token'],
            'source' => $detailed['source'],
            'endpoint' => $detailed['endpoint'],
        ];
    }

    /**
     * Resolve runtime credentials with denial reason metadata.
     *
     * @param array $config Provider instance config.
     * @param int|null $preferreduserid Preferred user id for token resolution.
     * @return array{token:string,source:string,endpoint:string,reason:string}
     */
    public static function resolve_runtime_credentials_detailed(array $config, ?int $preferreduserid = null): array {
        $userid = self::resolve_runtime_userid($preferreduserid);
        if ($userid !== null) {
            $usercredentials = self::resolve_user_credentials($userid);
            if ($usercredentials['token'] !== '') {
                return [
                    'token' => $usercredentials['token'],
                    'source' => $usercredentials['source'],
                    'endpoint' => $usercredentials['endpoint'],
                    'reason' => 'resolved_user',
                ];
            }
        }

        if (!self::can_use_system_fallback($config)) {
            return ['token' => '', 'source' => '', 'endpoint' => '', 'reason' => 'system_fallback_not_permitted'];
        }

        $systemtoken = trim((string) ($config['systemtoken'] ?? ''));
        if ($systemtoken === '') {
            return ['token' => '', 'source' => '', 'endpoint' => '', 'reason' => 'system_token_missing'];
        }

        return [
            'token' => $systemtoken,
            'source' => self::SOURCE_SYSTEM,
            'endpoint' => trim((string) ($config['systemendpoint'] ?? '')),
            'reason' => 'resolved_system',
        ];
    }

    /**
     * Check the minimum provider configuration.
     *
     * @param array $config Provider instance config.
     * @return bool
     */
    public static function has_minimum_configuration(array $config): bool {
        if (class_exists(\local_aitokenvault\token_repository::class)) {
            return true;
        }

        return trim((string) ($config['systemtoken'] ?? '')) !== '';
    }

    /**
     * Resolve user token credentials from the vault plugin.
     *
     * @param int $userid User id.
     * @return array{token:string,source:string,endpoint:string}
     */
    private static function resolve_user_credentials(int $userid): array {
        if (self::$testusercredentialsresolver) {
            return (self::$testusercredentialsresolver)($userid);
        }

        if (!class_exists(\local_aitokenvault\token_repository::class)) {
            return ['token' => '', 'source' => '', 'endpoint' => ''];
        }

        $record = \local_aitokenvault\token_repository::get_user_token_record($userid, 'openai');
        if (!$record || empty($record->tokenenc)) {
            return ['token' => '', 'source' => '', 'endpoint' => ''];
        }

        if (
            !empty($record->status)
            && ($record->status === \local_aitokenvault\token_repository::STATUS_INVALID
                || $record->status === \local_aitokenvault\token_repository::STATUS_REVOKED)
        ) {
            return ['token' => '', 'source' => '', 'endpoint' => ''];
        }

        try {
            $token = (string) \local_aitokenvault\token_repository::get_user_token_plaintext($userid, 'openai');
        } catch (\Throwable $e) {
            return ['token' => '', 'source' => '', 'endpoint' => ''];
        }

        $token = trim($token);
        if ($token === '') {
            return ['token' => '', 'source' => '', 'endpoint' => ''];
        }

        return [
            'token' => $token,
            'source' => self::SOURCE_USER,
            'endpoint' => trim((string) ($record->endpointurl ?? '')),
        ];
    }

    /**
     * Decide whether system fallback is available in this request.
     *
     * @param array $config Provider instance config.
     * @return bool
     */
    private static function can_use_system_fallback(array $config): bool {
        if (self::$testfallbackresolver) {
            return (bool) (self::$testfallbackresolver)($config);
        }

        $allowfallback = !empty($config['allowfallback']);
        if (!$allowfallback) {
            return false;
        }

        if (!function_exists('has_capability') || !class_exists(\context_system::class)) {
            return false;
        }

        return has_capability('aiprovider/byotokenrouter:usesystemtoken', \context_system::instance());
    }

    /**
     * Resolve the current runtime user id.
     *
     * @return int|null
     */
    private static function resolve_runtime_userid(?int $preferreduserid = null): ?int {
        if (!empty($preferreduserid) && $preferreduserid > 0) {
            return $preferreduserid;
        }

        if (self::$testruntimeuserresolver) {
            return (self::$testruntimeuserresolver)();
        }

        global $USER;

        if (!empty($USER) && !empty($USER->id) && (int) $USER->id > 0) {
            return (int) $USER->id;
        }

        return null;
    }
}
