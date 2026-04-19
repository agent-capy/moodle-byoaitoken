<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Strings for component aiprovider_byotokenrouter.
 *
 * @package    aiprovider_byotokenrouter
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'BYOトークンルータープロバイダ';
$string['privacy:metadata'] = 'BYOトークンルータープロバイダは個人データを直接保存しません。';
$string['byotokenrouter:usesystemtoken'] = 'システムAIトークンのフォールバックを使用する';
$string['allowfallback'] = 'システムトークンへのフォールバックを許可する';
$string['allowfallback_help'] = 'リクエストポリシーで許可される場合に限り、この provider instance の system token へフォールバックします。';
$string['defaultmodel'] = '既定のテキストモデル';
$string['defaultmodel_help'] = 'action 固有の上書きがない場合に text action で使用する既定モデルです。';
$string['err:capabilityrequired'] = 'このコンテキストでは AI 機能の利用が許可されていません。';
$string['err:nonbyousagelimit'] = '非BYO利用のAI上限に達しました。';
$string['err:tokenmissing'] = '有効な user token がなく、このリクエストでは system fallback も許可されていません。';
$string['err:systemendpoint'] = 'endpoint は HTTPS を使用する必要があります。';
$string['systemendpoint'] = 'システム用エンドポイントURL';
$string['systemendpoint_help'] = 'この provider instance が system 負担で実行される際に使用する任意の API エンドポイントです。';
$string['systemtoken'] = 'システムトークン';
$string['systemtoken_help'] = 'system 負担の AI 実行で使うフォールバックトークンです。user 負担のトークン解決は companion vault plugin が担当します。';
