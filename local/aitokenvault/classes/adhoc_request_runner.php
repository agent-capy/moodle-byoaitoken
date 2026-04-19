<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_aitokenvault;

use core\http_client;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\RequestOptions;

/**
 * Executes one user-originated AI request in adhoc context.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class adhoc_request_runner {
    /** @var null|callable */
    private static $testtokenrecordresolver = null;

    /** @var null|callable */
    private static $testtokenresolver = null;

    /** @var null|callable */
    private static $testsender = null;

    /**
     * Set test resolvers for deterministic unit testing.
     *
     * @param callable|null $tokenrecordresolver Resolver for token record lookup.
     * @param callable|null $tokenresolver Resolver for token plaintext lookup.
     * @param callable|null $sender Resolver for HTTP execution.
     * @return void
     */
    public static function set_test_resolvers(
        ?callable $tokenrecordresolver = null,
        ?callable $tokenresolver = null,
        ?callable $sender = null
    ): void {
        self::$testtokenrecordresolver = $tokenrecordresolver;
        self::$testtokenresolver = $tokenresolver;
        self::$testsender = $sender;
    }

    /**
     * Reset test resolvers.
     *
     * @return void
     */
    public static function reset_test_resolvers(): void {
        self::$testtokenrecordresolver = null;
        self::$testtokenresolver = null;
        self::$testsender = null;
    }

    /**
     * Execute a request payload.
     *
     * @param array $payload Normalized task payload.
     * @return array
     */
    public static function run(array $payload): array {
        $originatoruserid = (int) ($payload['originatoruserid'] ?? 0);
        if ($originatoruserid > 0 && !policy_checker::is_policy_accepted($originatoruserid)) {
            $classification = error_classifier::classify_local_error('policy_required');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        $action = trim((string) ($payload['requestedaction'] ?? ''));
        $placement = action_policy::normalise_placement((string) (($payload['placement'] ?? null) ?? ($payload['requestmeta']['placement'] ?? '')));
        if (
            !in_array($action, ['generate_text', 'summarise_text', 'explain_text'], true)
            || !action_policy::is_action_permitted($placement, $action)
        ) {
            $classification = error_classifier::classify_local_error('action_not_permitted');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        $meta = is_array($payload['requestmeta'] ?? null) ? $payload['requestmeta'] : [];
        $prompt = trim((string) ($meta['prompttext'] ?? $meta['prompt'] ?? ''));
        if ($prompt === '') {
            $classification = error_classifier::classify_local_error('prompt_missing');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        if ($originatoruserid <= 0) {
            $classification = error_classifier::classify_local_error('originator_missing');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        $contextid = isset($payload['contextid']) ? (int) ($payload['contextid'] ?? 0) : null;
        if (!access_policy::can_user_use_ai($originatoruserid, $contextid)) {
            $classification = error_classifier::classify_local_error('capability_required');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        $tokenrecord = self::get_token_record($originatoruserid);
        if (!$tokenrecord || empty($tokenrecord->tokenenc)) {
            $classification = error_classifier::classify_local_error('token_missing');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        try {
            $token = (string) self::get_token_plaintext($originatoruserid);
        } catch (\Throwable $e) {
            $classification = error_classifier::classify_local_error('token_decrypt_failed');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'failed',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        $token = trim($token);
        if ($token === '') {
            $classification = error_classifier::classify_local_error('token_missing');
            $messaging = error_message_resolver::resolve($classification['errortype']);
            return [
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    (string) ($payload['requestid'] ?? '')
                ),
                'requestid' => $payload['requestid'] ?? null,
            ];
        }

        $model = trim((string) ($meta['model'] ?? ''));
        if ($model === '') {
            $model = 'gpt-4o-mini';
        }

        $requestid = (string) ($payload['requestid'] ?? '');
        $request = self::build_request(
            self::build_chat_endpoint((string) ($tokenrecord->endpointurl ?? '')),
            $token,
            $prompt,
            $model,
            $originatoruserid,
            $requestid
        );

        try {
            $response = self::send_request($request);
        } catch (\Throwable $e) {
            $classification = error_classifier::classify_local_error('network_error');
            $messaging = error_message_resolver::resolve($classification['errortype'], trim($e->getMessage()));
            return [
                'status' => 'failed',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'message' => $messaging['message'],
                'hint' => $messaging['hint'],
                'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                    $classification['errortype'],
                    $classification['errorcode'],
                    $classification['retryable'],
                    $requestid
                ),
                'requestid' => $requestid !== '' ? $requestid : null,
            ];
        }

        $statuscode = $response->getStatusCode();
        $rawbody = (string) $response->getBody();
        $decoded = json_decode($rawbody, true);

        if ($statuscode >= 200 && $statuscode < 300) {
            $usage = is_array($decoded['usage'] ?? null) ? $decoded['usage'] : [];
            $providerrequestid = trim((string) ($decoded['id'] ?? ''));

            return [
                'status' => 'success',
                'message' => get_string('taskrunner:success', 'local_aitokenvault'),
                'requesttokens' => (int) ($usage['prompt_tokens'] ?? 0),
                'responsetokens' => (int) ($usage['completion_tokens'] ?? 0),
                'totaltokens' => (int) (($usage['prompt_tokens'] ?? 0) + ($usage['completion_tokens'] ?? 0)),
                'modelname' => trim((string) ($decoded['model'] ?? $model)),
                'requestid' => $providerrequestid !== '' ? $providerrequestid : ($requestid !== '' ? $requestid : null),
            ];
        }

        $errormessage = self::extract_error_message($decoded, $rawbody, $response->getReasonPhrase());
        $classification = error_classifier::classify_http_error($statuscode, $errormessage);
        $messaging = error_message_resolver::resolve($classification['errortype'], $errormessage);

        return [
            'status' => 'failed',
            'errortype' => $classification['errortype'],
            'errorcode' => $classification['errorcode'],
            'retryable' => $classification['retryable'],
            'message' => $messaging['message'],
            'hint' => $messaging['hint'],
            'admindiagnostics' => error_message_resolver::build_admin_diagnostics(
                $classification['errortype'],
                $classification['errorcode'],
                $classification['retryable'],
                $requestid
            ),
            'requestid' => $requestid !== '' ? $requestid : null,
        ];
    }

    /**
     * Build endpoint URL for chat completions.
     *
     * @param string $endpoint Endpoint from token record.
     * @return string
     */
    private static function build_chat_endpoint(string $endpoint): string {
        $endpoint = trim($endpoint);
        if ($endpoint === '') {
            return 'https://api.openai.com/v1/chat/completions';
        }

        $endpoint = rtrim($endpoint, '/');
        if (preg_match('#/v1/chat/completions$#', $endpoint)) {
            return $endpoint;
        }

        if (preg_match('#/v1$#', $endpoint)) {
            return $endpoint . '/chat/completions';
        }

        return $endpoint . '/v1/chat/completions';
    }

    /**
     * Build HTTP request object.
     *
     * @param string $endpoint Endpoint URL.
     * @param string $token API token.
     * @param string $prompt Prompt text.
     * @param string $model Model name.
     * @param int $userid User id.
     * @param string $requestid Idempotency request id.
     * @return Request
     */
    private static function build_request(
        string $endpoint,
        string $token,
        string $prompt,
        string $model,
        int $userid,
        string $requestid
    ): Request {
        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
            'user' => (string) $userid,
        ];

        $headers = [
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json',
        ];

        if ($requestid !== '') {
            $headers['X-Request-Id'] = $requestid;
        }

        return new Request('POST', $endpoint, $headers, json_encode($payload));
    }

    /**
     * Extract error message from API response.
     *
     * @param array|null $decoded Decoded JSON body.
     * @param string $rawbody Raw response body.
     * @param string $fallback Fallback reason phrase.
     * @return string
     */
    private static function extract_error_message(?array $decoded, string $rawbody, string $fallback): string {
        if (is_array($decoded) && !empty($decoded['error'])) {
            if (is_array($decoded['error']) && !empty($decoded['error']['message'])) {
                return trim((string) $decoded['error']['message']);
            }

            if (is_string($decoded['error'])) {
                return trim($decoded['error']);
            }
        }

        if (trim($rawbody) !== '') {
            return trim($rawbody);
        }

        return trim($fallback);
    }

    /**
     * Lookup token record.
     *
     * @param int $originatoruserid Originator user id.
     * @return object|null
     */
    private static function get_token_record(int $originatoruserid): ?object {
        if (self::$testtokenrecordresolver) {
            return (self::$testtokenrecordresolver)($originatoruserid);
        }

        return token_repository::get_user_token_record($originatoruserid, 'openai');
    }

    /**
     * Lookup plaintext token.
     *
     * @param int $originatoruserid Originator user id.
     * @return string|null
     */
    private static function get_token_plaintext(int $originatoruserid): ?string {
        if (self::$testtokenresolver) {
            return (self::$testtokenresolver)($originatoruserid);
        }

        return token_repository::get_user_token_plaintext($originatoruserid, 'openai');
    }

    /**
     * Execute HTTP request.
     *
     * @param Request $request Request object.
     * @return object
     */
    private static function send_request(Request $request): object {
        if (self::$testsender) {
            return (self::$testsender)($request);
        }

        $client = \core\di::get(http_client::class);
        return $client->send($request, [
            RequestOptions::HTTP_ERRORS => false,
            RequestOptions::TIMEOUT => 30,
        ]);
    }
}
