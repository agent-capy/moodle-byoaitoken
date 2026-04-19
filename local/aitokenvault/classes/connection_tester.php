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
 * Lightweight token connectivity tester.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class connection_tester {
    /**
     * Validate a token by calling a low-cost models endpoint.
     *
     * @param string $token API token.
     * @param string|null $endpoint Optional endpoint override.
     * @return array{ok:bool,message:string,httpstatus:int|null}
     */
    public static function test_openai_compatible(string $token, ?string $endpoint = null): array {
        $token = trim($token);
        if ($token === '') {
            return [
                'ok' => false,
                'message' => get_string('validation:tokenmissing', 'local_aitokenvault'),
                'httpstatus' => null,
            ];
        }

        $url = self::build_models_endpoint($endpoint);
        $request = new Request('GET', $url, [
            'Authorization' => 'Bearer ' . $token,
            'Accept' => 'application/json',
        ]);

        $client = \core\di::get(http_client::class);

        try {
            $response = $client->send($request, [
                RequestOptions::HTTP_ERRORS => false,
                RequestOptions::TIMEOUT => 15,
            ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => get_string('validation:networkerror', 'local_aitokenvault', s($e->getMessage())),
                'httpstatus' => null,
            ];
        }

        $status = $response->getStatusCode();
        if ($status >= 200 && $status < 300) {
            return [
                'ok' => true,
                'message' => get_string('validation:success', 'local_aitokenvault'),
                'httpstatus' => $status,
            ];
        }

        $reason = self::extract_error_message((string) $response->getBody());
        if ($reason === '') {
            $reason = $response->getReasonPhrase();
        }

        return [
            'ok' => false,
            'message' => get_string('validation:httpfailure', 'local_aitokenvault', [
                'status' => $status,
                'reason' => $reason,
            ]),
            'httpstatus' => $status,
        ];
    }

    /**
     * Build the target URL for connectivity tests.
     *
     * @param string|null $endpoint Endpoint override.
     * @return string
     */
    private static function build_models_endpoint(?string $endpoint): string {
        $endpoint = trim((string) $endpoint);
        if ($endpoint === '') {
            return 'https://api.openai.com/v1/models';
        }

        $endpoint = rtrim($endpoint, '/');
        if (preg_match('#/v1/models$#', $endpoint)) {
            return $endpoint;
        }

        if (preg_match('#/v1$#', $endpoint)) {
            return $endpoint . '/models';
        }

        return $endpoint . '/v1/models';
    }

    /**
     * Extract provider error details from response body.
     *
     * @param string $body Response body.
     * @return string
     */
    private static function extract_error_message(string $body): string {
        if ($body === '') {
            return '';
        }

        $decoded = json_decode($body, true);
        if (is_array($decoded) && !empty($decoded['error'])) {
            if (is_array($decoded['error']) && !empty($decoded['error']['message'])) {
                return trim((string) $decoded['error']['message']);
            }

            if (is_string($decoded['error'])) {
                return trim($decoded['error']);
            }
        }

        return trim($body);
    }
}
