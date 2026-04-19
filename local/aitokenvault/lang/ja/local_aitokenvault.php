<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Strings for component local_aitokenvault.
 *
 * @package    local_aitokenvault
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'AIトークン保管庫';
$string['local/aitokenvault:useai'] = 'BYOトークン保管庫経由でAI機能を利用する';
$string['apitoken'] = 'APIトークン';
$string['apitoken_help'] = '外部 AI ベンダーが発行した token を入力してください。メタデータのみ更新する場合は空欄のままでも構いません。';
$string['billingconsent'] = 'この token による API 利用料は自分の負担であることを理解しました。';
$string['billingconsent_help'] = 'この同意は Moodle の AI usage policy 承諾とは別であり、外部ベンダー側の課金責任を確認するものです。';
$string['billingnotice'] = '課金責任';
$string['billingnotice_desc'] = '個人 token で送信されたリクエストは、外部 AI provider から課金される場合があります。この plugin はその責任を Moodle サイト管理者へ移しません。';
$string['crypto:decryptfailed'] = '保存済み token の復号に失敗しました。';
$string['crypto:encryptfailed'] = 'token の暗号化に失敗しました。';
$string['crypto:opensslmissing'] = 'token を安全に保存するには OpenSSL が必要です。';
$string['crypto:secretmissing'] = 'token 保存前に MOODLE_AI_TOKEN_VAULT_KEY または $CFG->local_aitokenvault_key を設定してください。';
$string['currentstatus'] = '現在の状態';
$string['deletetoken'] = 'トークンを削除';
$string['endpointurl'] = 'エンドポイントURL';
$string['endpointurl_help'] = '互換 API 用の任意のカスタム endpoint です。既定の provider endpoint を使う場合は空欄のままにします。';
$string['err:billingconsentrequired'] = 'token を保存する前に課金責任への同意が必要です。';
$string['err:endpointurl'] = '有効な endpoint URL を入力してください。';
$string['err:tokenrequired'] = 'API token を入力してください。';
$string['error:user:policyrequired'] = 'AI 利用ポリシーが未承諾です。';
$string['error:hint:policyrequired'] = 'AI ポリシー確認画面で承諾したうえで、再実行してください。';
$string['error:user:capabilityrequired'] = 'このコンテキストでは AI 機能の利用が許可されていません。';
$string['error:hint:capabilityrequired'] = '管理者に role capability local/aitokenvault:useai の設定を確認してください。';
$string['error:user:nonbyousagelimit'] = '非BYO利用のAI上限に達しました。';
$string['error:hint:nonbyousagelimit'] = '時間をおいて再試行するか、設定画面でBYOトークンを登録してください。';
$string['error:user:actionnotpermitted'] = 'この placement では指定された AI action は許可されていません。';
$string['error:hint:actionnotpermitted'] = 'この placement で許可される action を選ぶか、実行可能な placement から実行してください。';
$string['error:user:tokenmissing'] = 'このリクエストで利用可能な AI token がありません。';
$string['error:hint:tokenmissing'] = '個人 token を登録・更新するか、管理者に system fallback の設定と許可を依頼してください。';
$string['error:user:tokenrevoked'] = '設定された AI token は失効または期限切れの可能性があります。';
$string['error:hint:tokenrevoked'] = '設定画面で token を更新し、接続テストを再実行してください。';
$string['error:user:providerauthfailed'] = 'AI provider で認証に失敗しました。';
$string['error:hint:providerauthfailed'] = 'token の有効性と provider 側のアクセス設定を確認して再試行してください。';
$string['error:user:endpointinvalid'] = 'AI endpoint が不正、またはルートに到達できません。';
$string['error:hint:endpointinvalid'] = 'endpoint URL の形式とパスを確認し、接続テストを実行してください。';
$string['error:user:modelmismatch'] = '選択した model は現在の provider 設定では利用できません。';
$string['error:hint:modelmismatch'] = 'provider 設定または request metadata でサポート済み model を選択してください。';
$string['error:user:quotaexceeded'] = 'AI provider の利用 quota を超過しています。';
$string['error:hint:quotaexceeded'] = 'provider 側の quota を拡張するか、課金期間のリセット後に再試行してください。';
$string['error:user:ratelimit'] = 'AI provider の rate limit に達しました。';
$string['error:hint:ratelimit'] = '少し待ってから再試行するか、同時リクエスト数を減らしてください。';
$string['error:user:providerservererror'] = 'AI provider 側で一時的なサーバーエラーが発生しました。';
$string['error:hint:providerservererror'] = '時間をおいて再試行し、継続する場合は provider の障害情報とログを確認してください。';
$string['error:user:networkerror'] = 'AI provider への接続でネットワークエラーが発生しました。';
$string['error:hint:networkerror'] = 'ネットワーク接続と endpoint 到達性を確認して再試行してください。';
$string['error:user:invalidpayload'] = 'リクエスト payload が不足または不正です。';
$string['error:hint:invalidpayload'] = 'payload の必須項目を確認して再送信してください。';
$string['error:user:unknown'] = '不明なエラーで AI リクエストに失敗しました。';
$string['error:hint:unknown'] = 'request id と errortype でログを確認し、必要に応じて再試行してください。';
$string['lastvalidatedat'] = '最終検証日時';
$string['lastvalidationresult'] = '前回の検証結果';
$string['nevervalidated'] = '未検証';
$string['organizationid'] = 'Organization';
$string['preferencesplaceholder'] = 'トークン管理 UI の骨組みは追加済みです。フォーム実装、接続検証、暗号化処理は次フェーズで実装します。';
$string['preferencespage'] = 'AIトークン設定';
$string['projectid'] = 'Project';
$string['providerfamily'] = 'Provider family';
$string['providerfamily:openai'] = 'OpenAI互換';
$string['settings:allowfallback'] = 'システムフォールバックを許可する';
$string['settings:allowfallback_desc'] = '明示的に許可されたリクエストについて、system 管理トークンへのフォールバックを有効にします。';
$string['settings:restrictstudentai'] = 'capability で学生のAI利用を制限する';
$string['settings:restrictstudentai_desc'] = '有効時は、AI機能実行に request context で local/aitokenvault:useai capability が必要になります。';
$string['settings:defaultproviderfamily'] = '既定の provider family';
$string['settings:defaultproviderfamily_desc'] = 'ユーザがトークン登録時に初期選択される provider family です。';
$string['settings:enablebyotokens'] = 'BYOトークンを有効化する';
$string['settings:enablebyotokens_desc'] = 'ユーザが自分の AI provider token を保存・管理できるようにします。';
$string['settings:monthlysoftlimit'] = '月次ソフト上限';
$string['settings:monthlysoftlimit_desc'] = 'トークン使用量監視のための任意の月次ソフト上限です。0 で無効化します。';
$string['settings:nonbyolimitdaily'] = '非BYO 24時間上限';
$string['settings:nonbyolimitdaily_desc'] = '直近24時間で、ユーザごとに system token で実行できる AI リクエスト回数の上限です。0 で無効化します。';
$string['settings:nonbyolimitweekly'] = '非BYO 1週間上限';
$string['settings:nonbyolimitweekly_desc'] = '直近1週間で、ユーザごとに system token で実行できる AI リクエスト回数の上限です。0 で無効化します。';
$string['settings:nonbyolimitmonthly'] = '非BYO 当月上限';
$string['settings:nonbyolimitmonthly_desc'] = '当月内で、ユーザごとに system token で実行できる AI リクエスト回数の上限です。0 で無効化します。';
$string['settings:systemtoken'] = 'システムバッチトークン';
$string['settings:systemtoken_desc'] = 'scheduled system batch リクエストで使用する token です。';
$string['settings:systemendpoint'] = 'システムバッチエンドポイントURL';
$string['settings:systemendpoint_desc'] = 'scheduled system batch 呼び出し用の任意 endpoint 上書きです。';
$string['settings:systemmodel'] = 'システムバッチモデル';
$string['settings:systemmodel_desc'] = 'scheduled system batch リクエストで使用する model 名です。';
$string['settings:systembatchprompt'] = 'システムバッチプロンプト';
$string['settings:systembatchprompt_desc'] = 'scheduled system batch のヘルスチェックで送信する prompt text です。';
$string['savetoken'] = 'トークンを保存';
$string['status:active'] = '有効';
$string['status:invalid'] = '無効';
$string['status:revoked'] = '失効';
$string['status:untested'] = '未検証';
$string['storedtoken'] = '保存済みトークン';
$string['task:system_batch'] = 'AIトークン保管庫 システムバッチ';
$string['task:user_originated'] = 'AIトークン保管庫 ユーザ起点リクエスト';
$string['testconnection'] = '接続テスト';
$string['taskrunner:invalidaction'] = 'adhoc リクエスト payload の action が未対応です。';
$string['taskrunner:originatormissing'] = 'adhoc リクエスト payload に originator user がありません。';
$string['taskrunner:promptmissing'] = 'adhoc リクエスト payload に prompt text がありません。';
$string['taskrunner:success'] = 'adhoc AI リクエストが正常に完了しました。';
$string['taskrunner:tokendecryptfailed'] = 'adhoc 実行で保存済み user token の復号に失敗しました。';
$string['taskrunner:tokenmissing'] = 'adhoc 実行に利用できる有効な user token がありません。';
$string['tokendeleted'] = '保存済みトークンを削除しました。';
$string['tokensaved'] = 'トークン設定を保存しました。';
$string['validation:decrypterror'] = '接続テスト用に保存済み token を読み取れませんでした。';
$string['validation:httpfailure'] = '接続テストに失敗しました (HTTP {$a->status}): {$a->reason}';
$string['validation:networkerror'] = 'ネットワークまたは endpoint の問題で接続テストに失敗しました: {$a}';
$string['validation:success'] = '接続テストに成功しました。';
$string['validation:tokenmissing'] = '接続テストに利用できる token がありません。';
