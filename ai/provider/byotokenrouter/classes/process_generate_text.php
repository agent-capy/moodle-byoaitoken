<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace aiprovider_byotokenrouter;

use GuzzleHttp\Psr7\Request;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Text generation processor.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process_generate_text extends abstract_processor {
    #[\Override]
    protected function create_request_object(string $userid): RequestInterface {
        $userobj = (object) [
            'role' => 'user',
            'content' => (string) $this->action->get_configuration('prompttext'),
        ];

        $requestobj = (object) [
            'model' => $this->get_model(),
            'user' => $userid,
            'messages' => [$userobj],
        ];

        return new Request(
            method: 'POST',
            uri: $this->get_endpoint(),
            headers: [
                'Content-Type' => 'application/json',
            ],
            body: json_encode($requestobj),
        );
    }

    #[\Override]
    protected function handle_api_success(ResponseInterface $response): array {
        $rawbody = (string) $response->getBody();
        $bodyobj = json_decode($rawbody);

        $choice = $bodyobj->choices[0] ?? null;
        $message = is_object($choice) && isset($choice->message) && is_object($choice->message)
            ? $choice->message
            : null;
        $usage = is_object($bodyobj) && isset($bodyobj->usage) && is_object($bodyobj->usage)
            ? $bodyobj->usage
            : null;

        return [
            'success' => true,
            'id' => $bodyobj->id ?? '',
            'generatedcontent' => $message->content ?? '',
            'finishreason' => $choice->finish_reason ?? '',
            'prompttokens' => (int) ($usage->prompt_tokens ?? 0),
            'completiontokens' => (int) ($usage->completion_tokens ?? 0),
            'model' => $bodyobj->model ?? $this->get_model(),
        ];
    }
}
