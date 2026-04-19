# Moodle 5.0 BYO AI Token 対応 実装タスク一覧

## 1. 前提と実装方針

本実装は、**Moodle 5.0 の AI Subsystem を前提に、Provider プラグインと companion plugin を分離して実装する**方針とする。Moodle の AI は **Provider plugin** と **Placement plugin** が Manager を介して疎結合に連携する設計であり、Provider は外部 AI API との接続・整形に責務を寄せる構造である。Moodle の開発者向け資料でも、Provider は外部 AI システム API に対する “thin wrapper” として扱うべきで、独自データ保存や余分な UI を持たせないことが推奨されている。 ([moodledev.io](https://moodledev.io/docs/5.0/apis/plugintypes/ai))

また、Moodle の OpenAI provider は **provider instance を作成し、インスタンス単位で API キー・site-wide rate limit・user rate limit・action 設定・モデル設定を持てる**。したがって、**費用負担別・用途別に provider instance を分ける**構成は、Moodle 標準の運用モデルと整合する。 ([docs.moodle.org](https://docs.moodle.org/en/OpenAI_API_provider))

さらに、Moodle の Task API では、**Scheduled task** は定期実行向け、**Adhoc task** は個別設定を持つ一回限り／バックグラウンド処理向けであり、Adhoc task は **custom data を持てて、別ユーザとして実行可能**である。よって、費用負担は「cron かどうか」ではなく、**その処理が user-originated か system-originated か**で判定する設計にする。 ([moodledev.io](https://moodledev.io/docs/5.0/apis/subsystems/task))

Moodle の AI placements は **既定で無効**で、初回利用時には **AI usage policy の承諾**が必要である。加えて、**コース／活動単位の AI access controls は 5.1 の新機能として文書化**されているため、**5.0 では course/activity 単位の ON/OFF を前提に設計してはいけない**。5.0 では placement 設定、provider action 設定、role/capability による制御を中心に組む。 ([docs.moodle.org](https://docs.moodle.org/en/AI_placements))

最後に、Moodle には **AI usage report** があり、管理者は AI provider の使用時刻・tokens・context・user を確認できる。独自の費用帰属管理を行う場合でも、**core の usage report を補完する独自レジャー**を別途持つべきである。 ([docs.moodle.org](https://docs.moodle.org/en/AI_usage_report))

---

## 2. 採用するプラグイン構成

## 2.1 必須構成

### A. `ai/provider/byotokenrouter`
目的:
- Moodle AI Subsystem から見える Provider 本体
- 実行時に「誰の token を使うか」を判定
- OpenAI / OpenAI-compatible / 将来 Azure compatible 等へルーティング

責務:
- AI action ごとの `process_*` 実装
- token 解決
- provider instance / action settings の管理
- API 呼び出し
- usage logging への記録

### B. `local/aitokenvault` または `admin/tool/aitokenvault`
目的:
- ユーザごとの AI token を管理する companion plugin

責務:
- ユーザ設定画面
- token 保存・更新・削除
- 接続テスト
- token 状態管理
- 同意文言表示
- 独自レジャー／管理レポート

## 2.2 任意構成

### C. `report/aicostledger` または `admin/tool/aitokenvault` 内レポート機能
目的:
- payer=user/system を含む独自の費用帰属ログ参照
- 部署別・コース別・ユーザ別の分析

---

## 3. 実装対象スコープ

## 3.1 初期リリースで実装するもの

- BYO token による **Generate text**
- BYO token による **Summarise text**
- BYO token による **Explain text**
- 管理者 token による **scheduled task / system batch**
- token 登録 UI
- token 接続テスト
- token の暗号化保存
- payer=user/system を含む監査ログ
- エラーハンドリング
- role/capability による利用制御

## 3.2 初期リリースで見送ってよいもの

- Generate image
- 複数プロバイダ切替 UI
- 学内課金・チャージバック連携
- gateway 方式
- ユーザごとの詳細な月次上限・利用統計 UI
- 5.1 以降の course/activity 単位 AI access controls への対応

---

# 4. 実装タスク

## Phase 0. 要件確定

### 0-1. 費用負担ルールの確定
- [ ] `payer=user` と `payer=system` の判定条件を文書化
- [ ] 判定基準を **実行主体**ではなく **処理起点**で定義
- [ ] 以下を明確化
  - [ ] ブラウザ操作直後の同期処理
  - [ ] ユーザ起点の adhoc task
  - [ ] 管理者起点の adhoc task
  - [ ] scheduled task
  - [ ] 失敗リトライ時の payer 継承
- [ ] `user-originated` の定義を固定
  - 例: 「リクエスト送信者が存在し、その人の利益のために生成される処理」

### 0-2. フォールバック方針の確定
- [ ] ユーザ token が無い場合の挙動を決定
  - [ ] 失敗させる
  - [ ] 管理者 token にフォールバックしない
  - [ ] 特定ロールのみフォールバック可
- [ ] token 失効時の挙動を決定
- [ ] quota 超過時の挙動を決定
- [ ] provider 側エラー時の挙動を決定

### 0-3. 対応アクション確定
- [ ] 初期リリース対象 action を確定
  - [ ] generate text
  - [ ] summarise text
  - [ ] explain text
  - [ ] generate image は見送り or 別 instance

### 0-4. 対応プロバイダ範囲の確定
- [ ] OpenAI API のみ対応
- [ ] OpenAI-compatible endpoint を許可するか
- [ ] Azure OpenAI 互換を含めるか
- [ ] 将来の拡張ポイントを定義

**受け入れ条件**
- 費用判定表が 1 枚で説明可能
- 例外ケースを含めて未定義項目がない

---

## Phase 1. プラグイン骨組み作成

### 1-1. Provider プラグイン作成
- [x] `ai/provider/byotokenrouter` のスキャフォールド作成
- [x] `version.php`
- [x] `db/services.php` 必要性確認
- [x] `db/access.php`
- [x] `lang/*`
- [x] `settings.php`
- [x] `classes/` 配下構成作成
- [x] privacy provider 実装方針決定

### 1-2. Companion plugin 作成
- [x] `local/aitokenvault` または `admin/tool/aitokenvault` 作成
- [x] 管理画面／ユーザ設定画面のエントリ作成
- [x] DB テーブル定義
- [x] 権限定義
- [ ] privacy API 対応

### 1-3. 命名と責務境界の固定
- [x] Provider に持たせる責務を明文化
- [x] Vault plugin に持たせる責務を明文化
- [x] 境界越え呼び出し API を整理

補足:
- `README.md` に初期スキャフォールドの責務境界、`db/services.php` を未追加とした理由、次フェーズへ持ち越す項目を整理済み。
- `local/aitokenvault` の privacy export / delete 実装は未着手のため、`privacy API 対応` は継続タスクとする。

**重要事項**
- Provider は thin wrapper 原則に寄せること。token 永続化・専用 UI・運用レポートまで Provider 側に抱え込まない。 ([moodledev.io](https://moodledev.io/docs/4.5/apis/plugintypes/ai/provider?utm_source=chatgpt.com))

---

## Phase 2. データ設計

## 2-1. ユーザ token 保存テーブル設計
作成候補テーブル: `local_aitokenvault_tokens`

推奨カラム:
- [x] `id`
- [x] `userid`
- [x] `providerfamily` 例: `openai`
- [x] `tokenenc` 暗号化済み token
- [x] `tokenfingerprint` 末尾識別用・重複判定用
- [x] `endpointurl`
- [x] `organizationid` nullable
- [x] `projectid` nullable
- [x] `status` `active|invalid|revoked|untested`
- [x] `lastvalidatedat`
- [x] `lastvalidationresult`
- [x] `timecreated`
- [x] `timemodified`

### 2-2. 独自利用ログテーブル設計
作成候補テーブル: `local_aitokenvault_usage`

推奨カラム:
- [x] `id`
- [x] `timecreated`
- [x] `userid`
- [x] `originatoruserid`
- [x] `payer` `user|system`
- [x] `executionmode` `interactive|adhoc|scheduled`
- [x] `providerinstanceid`
- [x] `providerfamily`
- [x] `action`
- [x] `placement`
- [x] `contextid`
- [x] `modelname`
- [x] `requesttokens`
- [x] `responsetokens`
- [x] `totaltokens`
- [x] `estimatedcost`
- [x] `status` `success|denied|fallback|failed`
- [x] `errortype`
- [x] `errorcode`
- [x] `requestid` 外部 API 側 request id があれば保存

### 2-3. 設定テーブル／config 設計
- [x] system token 設定
- [x] system endpoint 設定
- [x] default model 設定
- [x] user fallback 設定
- [ ] token 再検証ポリシー
- [x] monthly soft limit 設定
- [ ] logging level 設定

**重要事項**
- token を平文で保存しない
- token を user preference や profile field に直接置かない
- task customdata に token 本体を格納しない
- ログに token を出さない

---

## Phase 3. セキュリティ実装

### 3-1. token 保存
- [x] Moodle 環境で利用可能な暗号化手段を選定
- [x] 暗号鍵の配置方針確定
  - [x] config.php
  - [x] 環境変数
  - [ ] secrets manager
- [x] token 保存時に暗号化
- [x] 取得時のみ復号
- [x] マスク表示関数実装

### 3-2. token 漏えい防止
- [ ] 例外ログのサニタイズ
- [ ] HTTP クライアントの debug 出力無効化
- [ ] Authorization header の記録禁止
- [ ] DB バックアップ運用への注意喚起
- [ ] privacy API 対応
- [x] ユーザによる自己削除機能実装

### 3-3. 権限設計
新規 capability 候補:
- [x] `local/aitokenvault:managetoken`
- [x] `local/aitokenvault:viewownstatus`
- [x] `local/aitokenvault:viewallusage`
- [x] `local/aitokenvault:managesystemfallback`
- [x] `aiprovider/byotokenrouter:usesystemtoken`

**受け入れ条件**
- token が DB・画面・ログのどこにも平文露出しない
- 管理者でも平文 token を再表示しない

---

## Phase 4. ユーザ UI 実装

## 4-1. 設定ページ配置
推奨配置:
- `Preferences > AI tokens`

### 4-2. 入力フォーム
- [x] provider family 選択
- [x] API token 入力
- [x] endpoint URL 入力
- [ ] organization / project / deployment の任意入力
- [x] token 保存
- [x] token 更新
- [x] token 削除
- [x] 接続テスト
- [x] 最終検証日時表示
- [x] 現在状態表示
- [x] マスク済み token 表示

### 4-3. 文言
- [x] 「この token による API 利用料はユーザ負担」である旨を明記
- [x] Moodle の AI usage policy 承諾とは別に、外部 AI ベンダ課金責任を明記
- [x] 保存前同意チェックボックス実装可否の決定
- [ ] 失効・quota 超過・endpoint 不正の説明文言作成

補足:
- `Preferences > AI tokens` へのユーザ設定ナビゲーション追加は未着手で、現状は `Site administration > Plugins > Local plugins > AI token vault > AI token preferences` から到達する。
- `organization / project / deployment` は現時点で `organization / project` のみ実装済み。`deployment` は Azure 互換方針確定後に追加する。

### 4-4. 未設定時導線
- [ ] AI action 実行時に token 未設定なら設定ページへ誘導
- [ ] placement UI 上で分かるエラー文言
- [ ] 教員／学生で案内文を出し分けるか決定

**重要事項**
- Moodle の AI placements は初回利用時に AI usage policy 承諾を要求するが、それは外部ベンダ課金同意とは別物として扱うこと。 ([docs.moodle.org](https://docs.moodle.org/en/AI_placements))

---

## Phase 5. Provider 実装

## 5-1. action processor 実装
- [x] `process_generate_text`
- [x] `process_summarise_text`
- [x] `process_explain_text`
- [ ] `process_generate_image` は必要時のみ

### 5-2. token 解決ロジック
順序案:
1. [x] 実行コンテキスト判定
2. [ ] action 判定
3. [ ] originator 判定
4. [ ] payer 判定
5. [x] token 解決
6. [x] API 呼び出し
7. [x] usage 記録

### 5-3. token ソース
- [x] user token
- [x] system token
- [x] provider instance 固有 system token
- [ ] 将来 gateway token

補足:
- `aiprovider_byotokenrouter\helper::resolve_runtime_credentials()` で user token 優先、未解決時に capability と `allowfallback` 設定を満たす場合のみ provider instance system token を使用する実装を追加済み。

### 5-4. instance 設計
作成する provider instance 候補:
- [ ] `BYO Text`
- [ ] `BYO Image`
- [ ] `System Batch`

OpenAI provider では、provider instance 作成時に API key、organization、site-wide rate limit、user rate limit を設定し、さらに action ごとに model や system instruction を設定できる。BYOT 実装でも同様に、**用途別インスタンス分離**を採用する。 ([docs.moodle.org](https://docs.moodle.org/en/OpenAI_API_provider))

### 5-5. endpoint / model 対応
- [x] action ごとの model 設定
- [x] endpoint compatibility のチェック
- [ ] image action の model 制約反映
- [ ] provider family ごとの差異吸収

補足:
- provider instance 設定に `defaultmodel` を追加し、text action は未指定時に既定モデルを使用する。
- `systemendpoint` は provider 設定時に HTTPS 形式を検証する。

**受け入れ条件**
- 同じ provider プラグインで `payer=user` と `payer=system` を実行時に正しく切替できる
- [x] 未設定 token 時の失敗が期待どおり

補足:
- `aiprovider_byotokenrouter\abstract_processor::query_ai_api()` で token 未解決時に `err:tokenmissing` を返すようにし、曖昧な失敗を回避した。

---

## Phase 6. Task 連携実装

### 6-1. adhoc task 設計
- [x] ユーザ起点の重い AI 処理は adhoc task 化
- [ ] customdata に以下を保存
  - [x] `originatoruserid`
  - [x] `requestedaction`
  - [x] `contextid`
  - [x] `payer`
  - [x] `providerinstanceid`
  - [x] `requestmeta`
- [x] token 本体は保存しない
- [x] 必要なら `set_userid()` を利用

補足:
- `local_aitokenvault\adhoc_request_runner` を追加し、`run_user_originated` から OpenAI 互換 endpoint への実行と usage レジャー記録を行う本処理へ接続した。

Moodle の adhoc task は custom data を持てて、別ユーザとして実行可能であるため、**originator を task に持ち回り、payer 判定を再現する**実装が必要である。 ([moodledev.io](https://moodledev.io/docs/5.0/apis/subsystems/task))

### 6-2. scheduled task 設計
- [x] system batch 用 scheduled task を定義
- [x] retry 方針を定義
- [x] 冪等性を担保
- [x] failure 時の部分成功／部分失敗の扱い決定

Moodle の task は失敗時に再試行されるため、**AI API 呼び出しが重複課金にならないよう冪等性キーまたは重複防止設計**が必要である。Task API では失敗時のリトライが標準動作である。 ([moodledev.io](https://moodledev.io/docs/5.0/apis/subsystems/task))

### 6-3. payer 継承
- [x] initial request 時に payer 固定
- [x] retry 時も payer を変更しない
- [x] originator 不明時の既定値を定義
- [x] system 起点処理の監査可能性を確保

補足:
- `aiprovider_byotokenrouter\abstract_processor` で `originatoruserid` / `payer` / `executionmode` を action configuration から優先解決するようにし、未指定時は安全な既定値へフォールバックする実装を追加済み。
- `local_aitokenvault\task\request_payload` と `local_aitokenvault\task_dispatcher` を追加し、adhoc customdata の正規化・固定化・`set_userid()` 連携を実装済み。
- `requestid` による冪等キーを task payload / usage ledger に導入し、`usage_ledger::record_once()` で retry 時の重複記録を抑止する実装を追加済み。
- scheduled task (`run_system_batch`) で system payer の監査レコードを `local_aitokenvault_usage` に記録するようにした。
- adhoc は `requestid` が既に記録済みなら即時スキップし、同一リクエストの再試行で重複処理を避ける方針を採用した。
- `local_aitokenvault\batch_outcome` を追加し、batch 実行結果を `success|partial_success|failed|denied` に分類するルールを固定した。

**重要事項**
- `cron で動いたから system 払い` にはしない
- `adhoc task だから system 払い` にもしない
- `retry 時に token 無効化されていた場合の扱い` を明確化する

---

## Phase 7. 利用制御・運用制御

## 7-1. placement 制御
Moodle の AI placements は既定で無効であり、管理者が有効化する。Text editor placement では Generate text / Generate image、Course assistance placement では Summarise text / Explain text が提供される。 ([docs.moodle.org](https://docs.moodle.org/en/AI_placements))

- [ ] `aiplacement_editor` の有効化方針
- [ ] `aiplacement_courseassist` の有効化方針
- [ ] 学生に対する action 制限
- [ ] 教員のみに許可する action を整理

### 7-2. role/capability 制御
- [ ] site-wide capability 見直し
- [ ] student role の既定を決定
- [ ] teacher role の既定を決定
- [ ] manager role の既定を決定
- [ ] course permissions での制御方針整理

Moodle Docs では AI placement capability により site または course レベルでの制御方法が説明されている。一方、**course/activity 単位の AI ツール ON/OFF は 5.1 の新機能**であるため、5.0 実装では依存しないこと。 ([docs.moodle.org](https://docs.moodle.org/en/AI_placements))

### 7-3. レート制御
- [ ] site-wide 上限
- [ ] user 上限
- [ ] BYOT ユーザにも上限を掛けるか決定
- [ ] image action は別上限とするか決定

補足:
- `local_aitokenvault` に非BYOユーザ向けの期間別リクエスト上限設定
  (`nonbyolimitdaily`, `nonbyolimitweekly`, `nonbyolimitmonthly`) を追加。
- `local_aitokenvault\nonbyo_usage_limiter` を追加し、
  `local_aitokenvault_usage` の `payer=system` かつ `status in (success,fallback)` を
  24時間/7日/当月で集計して上限超過を判定する実装を反映。
- `aiprovider_byotokenrouter\abstract_processor` の system token 実行経路で
  上限超過時に `non_byo_usage_limit_exceeded` として拒否し、usage ledger に denied を記録する。

OpenAI provider instance では site-wide rate limit と user rate limit の設定が可能である。BYOT でも、**課金主体がユーザであってもシステム保護のためのレート制御は必要**である。 ([docs.moodle.org](https://docs.moodle.org/en/OpenAI_API_provider))

---

## Phase 8. ログ・レポート・監査

## 8-1. core usage report との役割分担
Moodle には AI usage report があり、管理者は **provider 使用時刻、tokens、context、user** を確認でき、閲覧は manager 向け capability で制御される。 ([docs.moodle.org](https://docs.moodle.org/en/AI_usage_report))

- [ ] core usage report を標準監査ソースとして扱う
- [ ] 独自ログは payer 判定の補完用途に限定する
- [ ] 重複記録の整合性確認

### 8-2. 独自レジャー
- [x] payer=user/system の記録
- [x] originator 記録
- [x] executionmode 記録
- [ ] estimatedcost 記録
- [x] denied / fallback / failed を明示
- [ ] export 機能要否確認

補足:
- `local_aitokenvault\usage_ledger` を追加し、`aiprovider_byotokenrouter\abstract_processor` から success/failed/denied/fallback を書き込む最小実装を反映済み。

### 8-3. 管理者レポート
- [ ] 日別 token 消費
- [ ] payer 別 token 消費
- [ ] action 別 token 消費
- [ ] user token 未設定率
- [ ] token 失効件数
- [ ] top users / top courses

**受け入れ条件**
- 「誰が」「何を」「誰負担で」「どこで」「どれだけ使ったか」を追跡可能

---

## Phase 9. エラー処理

## 9-1. エラー分類
- [x] token 未設定
- [x] token 失効
- [x] endpoint 不正
- [x] provider 認証失敗
- [x] quota 超過
- [x] rate limit
- [x] model 不整合
- [x] system fallback 不許可
- [x] placement/action 非許可
- [x] policy 未承諾

補足:
- `local_aitokenvault\error_classifier` を追加し、HTTP status と provider message から `token_revoked` / `endpoint_invalid` / `provider_auth_failed` / `quota_exceeded` / `rate_limit` / `model_mismatch` / `provider_server_error` を分類するようにした。
- `adhoc_request_runner` と provider processor の失敗記録は generic `http_error` ではなく、上記分類済み `errortype` / `errorcode` を usage ledger に残すようにした。
- local denial についても `system_fallback_not_permitted` / `action_not_permitted` / `invalid_payload` / `network_error` を共通分類し、result に `retryable` を持たせるようにした。
- `local_aitokenvault\policy_checker` を追加し、AI policy 未承諾時は `policy_required` として provider/adhoc の両方で実行前に拒否するようにした。
- `local_aitokenvault\action_policy` を追加し、placement が明示されている場合は `editor => generate_text のみ`, `courseassist => summarise/explain のみ` を強制するようにした。

### 9-2. ユーザ向けメッセージ
- [x] 原因が判別できる
- [x] 次に何をすべきか明確
- [x] token を漏らさない
- [x] 英語／日本語対応要否確認

補足:
- `local_aitokenvault\error_message_resolver` を追加し、`errortype` ごとのユーザ向け `message + hint` を返すようにした。
- provider/adhoc の失敗レスポンスは分類済みの user message を返し、network/server 系ではサニタイズ済み detail のみを補足表示するようにした。
- 生の provider message は token/email 等をマスクしてから利用するようにした。
- 上記 user-facing 文字列は `local_aitokenvault` の en/ja 両方に追加した。

### 9-3. 管理者向けメッセージ
- [x] ログでの詳細確認方法を提示
- [x] request id を含める
- [x] 再試行可否を表示

補足:
- adhoc task の `mtrace` は status / errortype / retryable / requestid を表示するようにした。
- provider/adhoc の失敗レスポンスに `admindiagnostics` を追加し、`errortype/errorcode/retryable/requestid` を一括で参照できるようにした。

**重要事項**
- 失敗理由を「AI エラー」で潰さない
- “ユーザが直せるエラー” と “管理者が直すエラー” を分離する

---

## Phase 10. テスト実装

## 10-1. 単体テスト
- [x] payer 判定関数
- [x] token 解決関数
- [x] token マスク関数
- [x] endpoint 正規化
- [x] usage log 記録
- [x] fallback 判定

補足:
- `local_aitokenvault/tests/request_payload_test.php` で requestid 冪等化と token 除外を確認する unit test を追加。
- `local_aitokenvault/tests/batch_outcome_test.php` で partial success / failed / denied の分類を確認する unit test を追加。
- `local_aitokenvault/tests/adhoc_request_runner_test.php` で endpoint 正規化と代表的な denied/success 分岐を確認する unit test を追加。
- `local_aitokenvault/tests/usage_ledger_test.php` で requestid 重複時の記録抑止を確認する unit test を追加。
- `local_aitokenvault/tests/error_classifier_test.php` で quota / rate limit / auth / endpoint / model / server error の分類を確認する unit test を追加。
- `local_aitokenvault/tests/error_classifier_test.php` を local denial と retryability の分類も確認する test に拡張。
- `local_aitokenvault/tests/error_message_resolver_test.php` を追加し、token マスクと user message/hint 生成を確認する unit test を追加。
- `local_aitokenvault/tests/error_message_resolver_test.php` に admin diagnostics 生成の unit test を追加。
- `local_aitokenvault/tests/policy_checker_test.php` で policy acceptance 判定の fail-open/fail-closed を確認する unit test を追加。
- `local_aitokenvault/tests/action_policy_test.php` で placement ごとの action 許可/拒否を確認する unit test を追加。
- `local_aitokenvault/tests/adhoc_request_runner_test.php` に policy_required と placement 拒否のケースを追加。
- `ai/provider/byotokenrouter/tests/helper_test.php` で user token 優先と system fallback の token 解決順序を確認する unit test を追加。
- `ai/provider/byotokenrouter/tests/helper_test.php` に detailed credential resolution の denial reason を確認する test を追加。
- `ai/provider/byotokenrouter/tests/payer_resolver_test.php` で explicit payer と credential source に基づく payer 判定を確認する unit test を追加。
- `ai/provider/byotokenrouter/tests/helper_test.php` に system fallback 許可時でも system token が空なら解決しないケースを追加し、fallback 判定を補強。

### 10-2. 統合テスト
- [x] editor placement から generate text
- [x] course assist から summarise
- [x] course assist から explain
- [x] token 未設定時の拒否
- [x] token 設定済み時の成功
- [x] scheduled task の system token 実行
- [x] adhoc task の user-originated 実行
- [x] retry 時の payer 維持

補足:
- `local_aitokenvault/tests/run_user_originated_task_test.php` を追加し、`run_user_originated` の実行で
  token 未設定時の denied 記録、token 設定時の success 記録、同一 requestid 再試行時の payer 維持（重複スキップ）を DB レベルで確認する integration-style test を追加。
- `local_aitokenvault/tests/run_user_originated_task_test.php` を拡張し、placement 付き許可ケースとして
  editor/generate、courseassist/summarise、courseassist/explain の成功経路を integration-style で確認する test を追加。
- `local_aitokenvault/classes/system_batch_runner.php` を追加し、scheduled system batch が system token で実際に 1 リクエスト実行できる最小ランナーを実装。
- `local_aitokenvault/tests/system_batch_runner_test.php` と `local_aitokenvault/tests/run_system_batch_task_test.php` を追加し、
  system token 未設定時 denied と設定時 success の ledger 記録を確認する integration-style test を追加。

### 10-3. セキュリティテスト
- [x] DB dump で token が読めない
- [x] 例外ログに token が出ない
- [x] マスク表示の破綻がない
- [x] 権限のないユーザが他人の token 状態を見られない

補足:
- `local_aitokenvault/tests/token_repository_security_test.php` を追加し、DB 保存値に平文 token が残らないこと、復号でのみ平文取得できることを確認する test を追加。
- 同 test で `mask_token()` の短文・長文ケースを確認し、マスク表示の破綻を防ぐ test を追加。
- `local_aitokenvault/tests/adhoc_request_runner_test.php` に、例外メッセージ中の token-like 値が user 向け message に露出しないことを確認する test を追加。
- `token_repository::get_viewable_record_summary()` を追加し、他ユーザ summary 参照時に
  `local/aitokenvault:viewallusage` を必須化するアクセス境界を実装。
- `local_aitokenvault/tests/token_visibility_access_test.php` で、一般ユーザの他人参照拒否と
  manager 権限による参照許可（かつ平文非露出）を確認する test を追加。

### 10-4. 負荷テスト
- [ ] 多数同時実行時の rate limit
- [ ] retry storm への耐性
- [ ] cron 頻度による backlog の確認

---

## Phase 11. 運用設計

## 11-1. 管理者運用手順
- [x] system token 登録手順
- [x] provider instance 作成手順
- [x] placement 有効化手順
- [x] capability 調整手順
- [x] token 障害時の対応手順
- [x] ログ確認手順

### 11-2. ユーザ運用手順
- [x] token 取得方法案内
- [x] token 登録方法
- [x] 接続テスト方法
- [x] 削除方法
- [x] 課金責任の説明
- [x] よくある失敗例

### 11-3. サポート設計
- [x] 失効 token 問い合わせ対応
- [x] quota 超過問い合わせ対応
- [x] provider 障害切り分け
- [x] 学内ポリシー違反時の対応

補足:
- 運用手順とサポート対応は `OPERATIONS_RUNBOOK.md` に統合し、
  管理者運用、ユーザ運用、問い合わせ一次切り分け、監査ログ確認手順を文書化した。

---

# 5. 重要な事項

## 5.1 最重要設計判断
- **費用負担判定は cron 基準ではなく origin 基準で行うこと**
- **Provider に永続データ責務を持たせすぎないこと**
- **token 本体を task やログに載せないこと**
- **user-originated adhoc task を system 払いにしないこと**
- **fallback を既定で無効にすること**
- **5.0 では 5.1 の course/activity AI access controls を前提にしないこと** ([moodledev.io](https://moodledev.io/docs/5.0/apis/subsystems/task))

## 5.2 実装で事故になりやすい箇所
- token 検証 API 呼び出し自体が課金対象になる可能性
- retry による重複課金
- API timeout と実際の課金成功の不一致
- ユーザ token が失効した後の queued adhoc task
- manager 実行でも user-originated であるケース
- Moodle core upgrade 時の AI API 変更追従

## 5.3 運用上の重要事項
- BYOT でもシステム保護のためのレート制限は必要
- ユーザの「自己負担」を UI と規約で明示する必要がある
- 画像生成は別 instance / 別権限 / 別上限にすべき
- 監査は core usage report と独自レジャーの二層で持つべき ([docs.moodle.org](https://docs.moodle.org/en/OpenAI_API_provider))

---

# 6. 実装前に必ず確認すべき事項

## 6.1 ビジネス・運用判断
- [ ] ユーザ token 未設定時は完全拒否でよいか
- [ ] 教員だけ system fallback を認めるか
- [ ] 学生の BYOT を許可するか
- [ ] 画像生成を初期リリースで有効化するか
- [ ] OpenAI-compatible endpoint を許容するか
- [ ] token の再検証周期は何日か
- [ ] 月次ソフト上限を設けるか
- [ ] 学内ヘルプデスクが token 関連問い合わせを受けるか

## 6.2 法務・規程
- [ ] 外部 AI への送信データ範囲の規程整備
- [ ] 個人契約 token の業務利用可否
- [ ] 組織データの外部送信可否
- [ ] 学生の自己負担可否
- [ ] 課金責任の明示文言
- [ ] privacy notice / records of processing の更新要否

## 6.3 技術判断
- [ ] 暗号鍵の保管方法
- [ ] HTTP クライアント選定
- [ ] endpoint validation の厳しさ
- [ ] model 一覧を固定値にするか自由入力にするか
- [ ] estimated cost を保存するか
- [ ] 重複課金防止キーをどう持つか
- [ ] provider instance を 3 つに分けるか 2 つにするか

## 6.4 Moodle バージョン戦略
- [ ] 5.0 固定で進めるか
- [ ] 5.1 対応見込みを先に織り込むか
- [ ] course/activity 単位 AI access controls を将来使うか

---

# 7. 推奨する最小実装順序

1. `local/aitokenvault` の token 保存・接続テスト
2. `ai/provider/byotokenrouter` の generate text
3. payer 判定と usage log
4. editor placement 連携
5. course assistance 連携
6. adhoc task 連携
7. scheduled task 連携
8. 管理レポート
9. 画像生成対応

---

# 8. 初期リリースの完了条件

- [ ] ユーザが自分の token を登録できる
- [ ] token が安全に保存される
- [ ] editor / course assistance で BYOT による AI 実行ができる
- [ ] user-originated 処理は user token を使う
- [ ] scheduled/system batch は system token を使う
- [ ] token 未設定・失効・quota 超過時に適切なエラーが出る
- [ ] AI usage report と独自レジャーで追跡可能
- [ ] 主要テストが通る
- [ ] 運用手順書がある

---

必要なら次に、この内容をそのまま GitHub Issues / Redmine / Backlog に切れる粒度まで分解した **WBS 形式**にして出します。
