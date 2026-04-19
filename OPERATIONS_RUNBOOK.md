# Moodle BYO AI Token Operations Runbook

This runbook describes day-to-day operations for the `moodle-byoaitoken` split plugins:

- `local/aitokenvault`
- `ai/provider/byotokenrouter`

The target platform is Moodle 5.0.

## 1. Admin Operations

### 1.1 Register System Token

1. Log in as site admin.
2. Open Site administration > Plugins > Local plugins > AI token vault.
3. Set the following settings:
   - System batch token (`local_aitokenvault/systemtoken`)
   - System batch endpoint URL (`local_aitokenvault/systemendpoint`) (optional)
   - System batch model (`local_aitokenvault/systemmodel`)
   - System batch prompt (`local_aitokenvault/systembatchprompt`)
   - Restrict student AI usage by capability (`local_aitokenvault/restrictstudentai`) (optional)
4. Save changes.
5. Confirm that the scheduled task `local_aitokenvault\task\run_system_batch` can execute and write ledger rows.

### 1.2 Create Provider Instance

1. Open Site administration > Plugins > AI > AI providers.
2. Create or edit an instance of BYO token router provider.
3. Configure:
   - Allow fallback to system token (default: off)
   - System token (only when fallback policy requires it)
   - System endpoint URL (HTTPS only)
   - Default text model
4. Save and verify provider configuration status.

### 1.3 Enable Placements

1. Enable required placements (for example editor and course assistance) in Moodle AI placement settings.
2. Confirm that placement/action restrictions are aligned with current policy:
   - editor: generate_text
   - courseassist: summarise_text, explain_text
3. Run one manual request per placement.

### 1.4 Capability Adjustment

Use role/capability defaults as baseline:

- `aiprovider/byotokenrouter:usesystemtoken`
- `local/aitokenvault:useai`
- `local/aitokenvault:managetoken`
- `local/aitokenvault:viewallusage`
- `local/aitokenvault:managesystemfallback`

Recommended initial policy:

- Student: no system fallback capability.
- Student: deny `local/aitokenvault:useai` when student usage should be blocked.
- Teacher/Editing teacher: policy dependent.
- Manager/Admin: full operations and audit capability.

### 1.5 Token Incident Response

When a token fails or is revoked:

1. Identify error type from ledger (`errortype`, `errorcode`) and task diagnostics.
2. For user token incidents:
   - Ask user to update token in preferences.
   - Re-run connection test.
3. For system token incidents:
   - Rotate `systemtoken`.
   - Validate endpoint/model settings.
4. Confirm recovery by successful adhoc/scheduled request.

### 1.6 Log Review Procedure

Use two layers for audit and troubleshooting:

1. Core AI usage report (global usage trace).
2. `local_aitokenvault_usage` ledger (payer, originator, executionmode, requestid, errortype).

Minimum fields to capture in incident ticket:

- `requestid`
- `errortype`
- `errorcode`
- `retryable`
- `payer`
- `executionmode`
- timestamp

### 1.7 Non-BYO Limit Verification

Use this procedure after changing non-BYO limit settings:

1. Open Site administration > Plugins > Local plugins > AI token vault.
2. Set one or more limits:
   - Non-BYO limit per 24 hours (`local_aitokenvault/nonbyolimitdaily`)
   - Non-BYO limit per 7 days (`local_aitokenvault/nonbyolimitweekly`)
   - Non-BYO limit per month (`local_aitokenvault/nonbyolimitmonthly`)
3. Ensure test user has no BYO token and request path is allowed to use system token fallback.
4. Execute AI requests until the configured threshold is reached.
5. Confirm next request is denied with non-BYO usage limit messaging.
6. Confirm `local_aitokenvault_usage` contains denied row with:
   - `payer=system`
   - `status=denied`
   - `errortype=non_byo_usage_limit_exceeded`
7. Confirm diagnostics include `window`, `used`, and `limit` values for support triage.

## 2. User Operations

### 2.1 How to Obtain a Token

1. Obtain a token from the approved external AI vendor account.
2. Confirm organization policy allows the selected vendor and plan.
3. Never share token value in email, chat, or ticket body.

### 2.2 Token Registration

1. Open AI token preferences (`/local/aitokenvault/preferences.php`).
2. Select provider family (`openai`).
3. Enter token and optional endpoint/organization/project.
4. Save.

### 2.3 Connection Test

1. Open preferences page.
2. Click Test connection.
3. If test fails, read user-facing hint and follow required action.

### 2.4 Token Deletion

1. Open preferences page.
2. Click Delete token.
3. Confirm that status and masked token display are cleared.

### 2.5 Billing Responsibility Notice

Users must acknowledge:

- API usage billed through personal token is user responsibility.
- Site operators do not absorb personal vendor charges.

### 2.6 Common Failure Cases

- `token_missing`: token not registered or empty.
- `token_revoked`: vendor-side token expired/revoked.
- `rate_limit`: request throughput too high.
- `quota_exceeded`: billing/quota limit reached.
- `endpoint_invalid`: endpoint URL/path mismatch.
- `policy_required`: Moodle AI policy not accepted.
- `non_byo_usage_limit_exceeded`: system-token usage for non-BYO user reached configured 24h/7d/month threshold.

## 3. Support Playbooks

### 3.1 Revoked Token Inquiry

1. Confirm `errortype=token_revoked`.
2. Ask user to regenerate token and update preferences.
3. Run connection test.
4. Close ticket after successful retry.

### 3.2 Quota Exceeded Inquiry

1. Confirm `errortype=quota_exceeded`.
2. Ask requester to verify vendor billing/quota dashboard.
3. Provide workaround (wait until cycle reset or increase quota).
4. Re-test after quota restoration.

### 3.3 Provider Outage Triage

1. Confirm `provider_server_error` or repeated `network_error`.
2. Check endpoint reachability and vendor status page.
3. If fallback path exists, evaluate temporary switch.
4. Track incident with request IDs and timestamps.

### 3.4 Policy Violation Handling

1. Confirm `policy_required` or placement/action denial.
2. Explain required policy acceptance and placement restrictions.
3. Escalate to governance owner when repeated violations occur.
4. Keep a minimal audit trail without storing token plaintext.

## 4. Release Checklist Mapping

This runbook supports initial release criteria:

- operational procedure documented
- token incident handling documented
- support desk triage documented
- audit/log review workflow documented
