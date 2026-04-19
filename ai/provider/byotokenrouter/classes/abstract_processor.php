<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

use core\http_client;
use core_ai\process_base;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;

/**
 * Base processor for OpenAI-compatible text actions.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class abstract_processor extends process_base {
    /**
     * Credentials selected for the current request.
     *
     * @var array{token:string,source:string,endpoint:string}
     */
    protected array $runtimecredentials = [
        'token' => '',
        'source' => '',
        'endpoint' => '',
    ];

    /**
     * Resolve endpoint for the current request.
     *
     * @return UriInterface
     */
    protected function get_endpoint(): UriInterface {
        $runtimeendpoint = trim((string) ($this->runtimecredentials['endpoint'] ?? ''));
        if ($runtimeendpoint !== '') {
            return new Uri($this->normalise_chat_completions_endpoint($runtimeendpoint));
        }

        if (method_exists($this->provider, 'get_runtime_endpoint')) {
            $providerendpoint = trim((string) $this->provider->get_runtime_endpoint());
            if ($providerendpoint !== '') {
                return new Uri($this->normalise_chat_completions_endpoint($providerendpoint));
            }
        }

        return new Uri('https://api.openai.com/v1/chat/completions');
    }

    /**
     * Resolve the model used for request generation.
     *
     * @return string
     */
    protected function get_model(): string {
        $model = trim((string) ($this->provider->config['defaultmodel'] ?? ''));
        return $model !== '' ? $model : 'gpt-4o-mini';
    }

    /**
     * Build request payload.
     *
     * @param string $userid Runtime user hash.
     * @return RequestInterface
     */
    abstract protected function create_request_object(string $userid): RequestInterface;

    /**
     * Handle a successful provider response.
     *
     * @param ResponseInterface $response API response.
     * @return array
     */
    abstract protected function handle_api_success(ResponseInterface $response): array;

    #[\Override]
    protected function query_ai_api(): array {
        $originatoruserid = $this->resolve_originator_userid();
        $contextid = null;
        try {
            $contextid = (int) ($this->action->get_configuration('contextid') ?? 0);
        } catch (\Throwable $e) {
            $contextid = null;
        }

        if (
            $originatoruserid !== null
            && class_exists(\local_aitokenvault\access_policy::class)
            && !\local_aitokenvault\access_policy::can_user_use_ai($originatoruserid, $contextid)
        ) {
            $classification = class_exists(\local_aitokenvault\error_classifier::class)
                ? \local_aitokenvault\error_classifier::classify_local_error('capability_required')
                : [
                    'errortype' => 'capability_required',
                    'errorcode' => 'capability_required',
                    'retryable' => false,
                ];

            $this->write_usage_ledger([
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
            ], $this->runtimecredentials);

            return [
                'success' => false,
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'errormessage' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['message']
                    : get_string('err:capabilityrequired', 'aiprovider_byotokenrouter'),
                'errorhint' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['hint']
                    : '',
                'admindiagnostics' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::build_admin_diagnostics(
                        $classification['errortype'],
                        $classification['errorcode'],
                        $classification['retryable'],
                        null
                    )
                    : '',
            ];
        }

        if (
            $originatoruserid !== null
            && class_exists(\local_aitokenvault\policy_checker::class)
            && !\local_aitokenvault\policy_checker::is_policy_accepted($originatoruserid)
        ) {
            $classification = class_exists(\local_aitokenvault\error_classifier::class)
                ? \local_aitokenvault\error_classifier::classify_local_error('policy_required')
                : [
                    'errortype' => 'policy_required',
                    'errorcode' => 'policy_required',
                    'retryable' => false,
                ];

            $this->write_usage_ledger([
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
            ], $this->runtimecredentials);

            return [
                'success' => false,
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'errormessage' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['message']
                    : get_string('err:policyrequired', 'aiprovider_byotokenrouter'),
                'errorhint' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['hint']
                    : '',
                'admindiagnostics' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::build_admin_diagnostics(
                        $classification['errortype'],
                        $classification['errorcode'],
                        $classification['retryable'],
                        null
                    )
                    : '',
            ];
        }

        $requestedaction = $this->resolve_requested_action_name();
        $placement = $this->resolve_placement();
        if (
            class_exists(\local_aitokenvault\action_policy::class)
            && !\local_aitokenvault\action_policy::is_action_permitted($placement, $requestedaction)
        ) {
            $classification = class_exists(\local_aitokenvault\error_classifier::class)
                ? \local_aitokenvault\error_classifier::classify_local_error('action_not_permitted')
                : [
                    'errortype' => 'action_not_permitted',
                    'errorcode' => 'action_not_permitted',
                    'retryable' => false,
                ];

            $this->write_usage_ledger([
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'placement' => $placement !== '' ? $placement : null,
            ], $this->runtimecredentials);

            return [
                'success' => false,
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'errormessage' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['message']
                    : get_string('err:actionnotpermitted', 'aiprovider_byotokenrouter'),
                'errorhint' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['hint']
                    : '',
                'admindiagnostics' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::build_admin_diagnostics(
                        $classification['errortype'],
                        $classification['errorcode'],
                        $classification['retryable'],
                        null
                    )
                    : '',
            ];
        }

        $resolution = helper::resolve_runtime_credentials_detailed($this->provider->config ?? [], $originatoruserid);
        $credentials = [
            'token' => $resolution['token'],
            'source' => $resolution['source'],
            'endpoint' => $resolution['endpoint'],
        ];
        $this->runtimecredentials = $credentials;

        if (($credentials['token'] ?? '') === '') {
            $classification = class_exists(\local_aitokenvault\error_classifier::class)
                ? \local_aitokenvault\error_classifier::classify_local_error((string) ($resolution['reason'] ?? 'token_missing'))
                : [
                    'errortype' => 'token_missing',
                    'errorcode' => 'token_missing',
                    'retryable' => false,
                ];
            $this->write_usage_ledger([
                'status' => 'denied',
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
            ], $credentials);

            return [
                'success' => false,
                'errortype' => $classification['errortype'],
                'errorcode' => $classification['errorcode'],
                'retryable' => $classification['retryable'],
                'errormessage' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['message']
                    : ($classification['errortype'] === 'system_fallback_not_permitted'
                        ? get_string('err:systemfallbacknotpermitted', 'aiprovider_byotokenrouter')
                        : get_string('err:tokenmissing', 'aiprovider_byotokenrouter')),
                'errorhint' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['hint']
                    : '',
                'admindiagnostics' => class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::build_admin_diagnostics(
                        $classification['errortype'],
                        $classification['errorcode'],
                        $classification['retryable'],
                        null
                    )
                    : '',
            ];
        }

        if (
            $originatoruserid !== null
            && ($credentials['source'] ?? '') === 'system'
            && class_exists(\local_aitokenvault\nonbyo_usage_limiter::class)
        ) {
            $limitevaluation = \local_aitokenvault\nonbyo_usage_limiter::evaluate($originatoruserid);
            if (!empty($limitevaluation['limited'])) {
                $classification = class_exists(\local_aitokenvault\error_classifier::class)
                    ? \local_aitokenvault\error_classifier::classify_local_error('non_byo_usage_limit_exceeded')
                    : [
                        'errortype' => 'non_byo_usage_limit_exceeded',
                        'errorcode' => 'non_byo_usage_limit_exceeded',
                        'retryable' => false,
                    ];

                $this->write_usage_ledger([
                    'status' => 'denied',
                    'errortype' => $classification['errortype'],
                    'errorcode' => $classification['errorcode'],
                ], $credentials);

                $admindiagnostics = class_exists(\local_aitokenvault\error_message_resolver::class)
                    ? \local_aitokenvault\error_message_resolver::build_admin_diagnostics(
                        $classification['errortype'],
                        $classification['errorcode'],
                        $classification['retryable'],
                        null
                    )
                    : '';

                if ($admindiagnostics !== '') {
                    $admindiagnostics .= ', window=' . (string) ($limitevaluation['window'] ?? '')
                        . ', used=' . (int) ($limitevaluation['used'] ?? 0)
                        . ', limit=' . (int) ($limitevaluation['limit'] ?? 0);
                }

                return [
                    'success' => false,
                    'errortype' => $classification['errortype'],
                    'errorcode' => $classification['errorcode'],
                    'retryable' => $classification['retryable'],
                    'errormessage' => class_exists(\local_aitokenvault\error_message_resolver::class)
                        ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['message']
                        : get_string('err:nonbyousagelimit', 'aiprovider_byotokenrouter'),
                    'errorhint' => class_exists(\local_aitokenvault\error_message_resolver::class)
                        ? \local_aitokenvault\error_message_resolver::resolve($classification['errortype'])['hint']
                        : '',
                    'admindiagnostics' => $admindiagnostics,
                ];
            }
        }

        $request = $this->create_request_object($this->provider->generate_userid($this->action->get_configuration('userid')));
        $request = $request->withAddedHeader('Authorization', 'Bearer ' . $credentials['token']);

        $client = \core\di::get(http_client::class);
        try {
            $response = $client->send($request, [
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (RequestException $e) {
            $this->write_usage_ledger([
                'status' => 'failed',
                'errortype' => 'request_exception',
                'errorcode' => (string) $e->getCode(),
            ], $credentials);

            return [
                'success' => false,
                'errortype' => 'request_exception',
                'errorcode' => $e->getCode(),
                'retryable' => true,
                'errormessage' => $e->getMessage(),
            ];
        }

        if ($response->getStatusCode() === 200) {
            $result = $this->handle_api_success($response);

            $status = (($credentials['source'] ?? '') === 'system') ? 'fallback' : 'success';
            $this->write_usage_ledger([
                'status' => $status,
                'requestid' => (string) ($result['id'] ?? ''),
                'modelname' => (string) ($result['model'] ?? $this->get_model()),
                'requesttokens' => (int) ($result['prompttokens'] ?? 0),
                'responsetokens' => (int) ($result['completiontokens'] ?? 0),
                'totaltokens' => (int) (($result['prompttokens'] ?? 0) + ($result['completiontokens'] ?? 0)),
            ], $credentials);

            return $result;
        }

        $result = $this->handle_api_error($response);
        $classification = class_exists(\local_aitokenvault\error_classifier::class)
            ? \local_aitokenvault\error_classifier::classify_http_error(
                (int) ($result['errorcode'] ?? $response->getStatusCode()),
                (string) ($result['errormessage'] ?? '')
            )
            : [
                'errortype' => 'http_error',
                'errorcode' => (string) ($result['errorcode'] ?? $response->getStatusCode()),
                'retryable' => false,
            ];
        $this->write_usage_ledger([
            'status' => 'failed',
            'errortype' => $classification['errortype'],
            'errorcode' => $classification['errorcode'],
        ], $credentials);

        $result['errortype'] = $classification['errortype'];
        $result['errorcode'] = $classification['errorcode'];
        $result['retryable'] = $classification['retryable'];
        if (class_exists(\local_aitokenvault\error_message_resolver::class)) {
            $messaging = \local_aitokenvault\error_message_resolver::resolve(
                $classification['errortype'],
                (string) ($result['errormessage'] ?? '')
            );
            $result['errormessage'] = $messaging['message'];
            $result['errorhint'] = $messaging['hint'];
            $result['admindiagnostics'] = \local_aitokenvault\error_message_resolver::build_admin_diagnostics(
                $classification['errortype'],
                $classification['errorcode'],
                $classification['retryable'],
                (string) ($result['requestid'] ?? '')
            );
        }

        return $result;
    }

    /**
     * Parse a non-200 API response.
     *
     * @param ResponseInterface $response API response.
     * @return array
     */
    protected function handle_api_error(ResponseInterface $response): array {
        $rawbody = (string) $response->getBody();
        $decoded = json_decode($rawbody);

        $message = $response->getReasonPhrase();
        if (is_object($decoded) && isset($decoded->error) && is_object($decoded->error) && isset($decoded->error->message)) {
            $message = (string) $decoded->error->message;
        } else if (trim($rawbody) !== '') {
            $message = trim($rawbody);
        }

        return [
            'success' => false,
            'errorcode' => $response->getStatusCode(),
            'errormessage' => $message,
        ];
    }

    /**
     * Write one row to the optional companion usage ledger.
     *
     * @param array $result Result details.
     * @param array $credentials Runtime credentials.
     * @return void
     */
    protected function write_usage_ledger(array $result, array $credentials): void {
        if (!class_exists(\local_aitokenvault\usage_ledger::class)) {
            return;
        }

        $userid = $this->resolve_request_userid();
        $originatoruserid = $this->resolve_originator_userid();
        $payer = $this->resolve_payer($credentials);

        $actionclass = $this->action::class;
        $actionname = substr($actionclass, (strrpos($actionclass, '\\') + 1));

        $contextid = null;
        try {
            $contextid = $this->action->get_configuration('contextid');
        } catch (\Throwable $e) {
            $contextid = null;
        }

        \local_aitokenvault\usage_ledger::record_once([
            'userid' => $userid,
            'originatoruserid' => $originatoruserid,
            'payer' => $payer,
            'executionmode' => $this->resolve_execution_mode(),
            'providerinstanceid' => $this->provider->id ?? null,
            'providerfamily' => 'openai',
            'action' => $actionname,
            'placement' => $this->resolve_placement(),
            'contextid' => $contextid,
            'modelname' => $result['modelname'] ?? null,
            'requesttokens' => $result['requesttokens'] ?? 0,
            'responsetokens' => $result['responsetokens'] ?? 0,
            'totaltokens' => $result['totaltokens'] ?? 0,
            'status' => $result['status'] ?? 'failed',
            'errortype' => $result['errortype'] ?? null,
            'errorcode' => $result['errorcode'] ?? null,
            'requestid' => $this->resolve_request_id($result),
        ]);
    }

    /**
     * Resolve execution mode for usage ledgering.
     *
     * @return string
     */
    protected function resolve_execution_mode(): string {
        try {
            $configured = trim((string) $this->action->get_configuration('executionmode'));
            if (in_array($configured, ['interactive', 'adhoc', 'scheduled'], true)) {
                return $configured;
            }
        } catch (\Throwable $e) {
            // Fall through to automatic inference.
        }

        if (defined('CLI_SCRIPT') && CLI_SCRIPT) {
            return $this->resolve_originator_userid() ? 'adhoc' : 'scheduled';
        }

        return 'interactive';
    }

    /**
     * Resolve request user id from action configuration or runtime user.
     *
     * @return int|null
     */
    protected function resolve_request_userid(): ?int {
        try {
            $userid = (int) $this->action->get_configuration('userid');
            if ($userid > 0) {
                return $userid;
            }
        } catch (\Throwable $e) {
            // Fallback to runtime user.
        }

        global $USER;
        if (!empty($USER->id) && (int) $USER->id > 0) {
            return (int) $USER->id;
        }

        return null;
    }

    /**
     * Resolve originator user id, with action custom data taking precedence.
     *
     * @return int|null
     */
    protected function resolve_originator_userid(): ?int {
        try {
            $originator = (int) $this->action->get_configuration('originatoruserid');
            if ($originator > 0) {
                return $originator;
            }
        } catch (\Throwable $e) {
            // Fallback to request user.
        }

        return $this->resolve_request_userid();
    }

    /**
     * Resolve payer with explicit config override support.
     *
     * @param array $credentials Runtime credentials.
     * @return string
     */
    protected function resolve_payer(array $credentials): string {
        $configured = null;
        try {
            $configured = (string) $this->action->get_configuration('payer');
        } catch (\Throwable $e) {
            // Fallback to credential source.
        }

        return payer_resolver::resolve($configured, $credentials['source'] ?? '');
    }

    /**
     * Resolve placement identifier from action configuration.
     *
     * @return string
     */
    protected function resolve_placement(): string {
        try {
            $configured = trim((string) $this->action->get_configuration('placement'));
            if ($configured !== '') {
                return class_exists(\local_aitokenvault\action_policy::class)
                    ? \local_aitokenvault\action_policy::normalise_placement($configured)
                    : $configured;
            }
        } catch (\Throwable $e) {
            // Continue.
        }

        try {
            $meta = $this->action->get_configuration('requestmeta');
            if (is_array($meta) && !empty($meta['placement'])) {
                $placement = trim((string) $meta['placement']);
                return class_exists(\local_aitokenvault\action_policy::class)
                    ? \local_aitokenvault\action_policy::normalise_placement($placement)
                    : $placement;
            }
        } catch (\Throwable $e) {
            // Continue.
        }

        return '';
    }

    /**
     * Resolve short action name from action class.
     *
     * @return string
     */
    protected function resolve_requested_action_name(): string {
        $actionclass = $this->action::class;
        return substr($actionclass, (strrpos($actionclass, '\\') + 1));
    }

    /**
     * Normalize endpoint to a chat-completions URL.
     *
     * @param string $endpoint Raw endpoint.
     * @return string
     */
    protected function normalise_chat_completions_endpoint(string $endpoint): string {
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
     * Resolve request id for idempotent ledger writes.
     *
     * @param array $result Provider result.
     * @return string|null
     */
    protected function resolve_request_id(array $result): ?string {
        if (!empty($result['requestid'])) {
            return trim((string) $result['requestid']);
        }

        if (!empty($result['id'])) {
            return trim((string) $result['id']);
        }

        try {
            $configured = trim((string) $this->action->get_configuration('requestid'));
            if ($configured !== '') {
                return $configured;
            }
        } catch (\Throwable $e) {
            // continue
        }

        try {
            $meta = $this->action->get_configuration('requestmeta');
            if (is_array($meta) && !empty($meta['requestid'])) {
                return trim((string) $meta['requestid']);
            }
        } catch (\Throwable $e) {
            // continue
        }

        return null;
    }
}
