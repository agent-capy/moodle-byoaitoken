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
 * Executes one scheduled system-token request.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class system_batch_runner {
    /** @var null|callable */
    private static $testsender = null;

    /**
     * Configure test sender.
     *
     * @param callable|null $sender Sender resolver.
     * @return void
     */
    public static function set_test_sender(?callable $sender = null): void {
        self::$testsender = $sender;
    }

    /**
     * Reset test sender.
     *
     * @return void
     */
    public static function reset_test_sender(): void {
        self::$testsender = null;
    }

    /**
     * Execute one scheduled system-token request.
     *
     * @param array $config Runner configuration.
     * @return array
     */
    public static function run(array $config): array {
        $token = trim((string) ($config['systemtoken'] ?? ''));
        if ($token === '') {
            $classification = error_classifier::classify_local_error('system_token_missing');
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
                    null
                ),
            ];
        }

        $prompt = trim((string) ($config['prompttext'] ?? 'Scheduled system batch health check.'));
        $model = trim((string) ($config['model'] ?? 'gpt-4o-mini'));
        $endpoint = self::build_chat_endpoint((string) ($config['endpoint'] ?? ''));

        $payload = [
            'model' => $model,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ],
            'user' => 'system-batch',
        ];

        $request = new Request('POST', $endpoint, [
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json',
        ], json_encode($payload));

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
                    null
                ),
            ];
        }

        $statuscode = $response->getStatusCode();
        $rawbody = (string) $response->getBody();
        $decoded = json_decode($rawbody, true);

        if ($statuscode >= 200 && $statuscode < 300) {
            $usage = is_array($decoded['usage'] ?? null) ? $decoded['usage'] : [];
            $providerrequestid = trim((string) ($decoded['id'] ?? ''));
            $requesttokens = (int) ($usage['prompt_tokens'] ?? 0);
            $responsetokens = (int) ($usage['completion_tokens'] ?? 0);

            return [
                'status' => 'success',
                'modelname' => trim((string) ($decoded['model'] ?? $model)),
                'requesttokens' => $requesttokens,
                'responsetokens' => $responsetokens,
                'totaltokens' => $requesttokens + $responsetokens,
                'requestid' => $providerrequestid !== '' ? $providerrequestid : null,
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
                null
            ),
        ];
    }

    /**
     * Build chat completions endpoint.
     *
     * @param string $endpoint Base endpoint.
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
}
