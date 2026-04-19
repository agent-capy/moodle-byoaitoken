## Moodle 5.0 BYO AI Token project

This workspace now contains the initial scaffold for a split Moodle AI implementation:

- `ai/provider/byotokenrouter`: thin AI provider that exposes Moodle AI actions and resolves runtime credentials.
- `local/aitokenvault`: companion plugin responsible for token storage, admin settings, and audit data.

### Current status

Current implementation covers scaffold plus a usable vault MVP:

- plugin metadata
- language strings
- capabilities
- provider hook registration
- initial database schema for token and usage tables
- token preferences form with save, update, delete
- connection test against OpenAI-compatible models endpoint
- validation status persistence in token records
- provider runtime credential resolution (user token first, capability-gated system fallback)
- provider text processors for generate/summarise/explain actions
- explicit token-missing error path before API call
- payer-aware usage ledger writes for denied/failed/success/fallback outcomes
- originator/payer/executionmode attribution hooks for task customdata handoff
- provider default model setting and HTTPS endpoint validation
- task scaffolding: adhoc payload normalizer/dispatcher and scheduled system batch registration
- idempotency key propagation (`requestid`) with duplicate ledger write suppression
- scheduled system batch now writes system-payer audit ticks to the usage ledger
- user-originated adhoc task now executes OpenAI-compatible requests through a background runner
- batch outcome classification now distinguishes success, partial success, failed, and denied
- initial unit tests added for request payload idempotency and batch outcome classification
- adhoc runner now has test seams for deterministic unit tests, with coverage for endpoint normalization and ledger requestid dedupe
- provider helper now has deterministic unit tests for user-first token resolution and permitted system fallback
- payer resolution is now extracted into a dedicated helper with unit tests, and fallback behavior now covers empty system-token denial
- shared error classification now maps common OpenAI-compatible failures into stable internal error types instead of flattening them to generic HTTP errors
- local denial paths now also emit stable error types and retryability flags, and adhoc task logs include retryable yes/no for operators
- policy acceptance is now enforced before provider and adhoc execution, and placement-aware action restrictions apply when placement metadata is supplied
- adhoc operator logs now include errortype and requestid in addition to retryability
- user-facing failures now return classified, actionable message+hint pairs with token-safe sanitization, with both English and Japanese string coverage
- error results now include compact admin diagnostics (`errortype/errorcode/retryable/requestid`) for operational triage
- integration-style task tests now cover user-originated adhoc execution, denied/success ledger outcomes, and payer preservation across requestid-based retries
- placement-aware integration-style tests now cover editor/generate and courseassist/summarise|explain permitted execution paths
- scheduled system batch now executes a real system-token request path (with endpoint/model/prompt settings) and records classified outcomes to the ledger
- security-focused tests now verify encrypted-at-rest token storage, mask stability, and no token leakage in user-facing exception-derived messages
- cross-user token status visibility is now capability-gated via token_repository, with tests proving non-privileged users are denied and manager-level access remains masked
- optional capability-based student restriction is now available (`local_aitokenvault/restrictstudentai` + `local/aitokenvault:useai`) on both provider and adhoc execution paths
- optional non-BYO per-user request limits are now available for 24-hour, 7-day, and current-month windows (`nonbyolimitdaily`, `nonbyolimitweekly`, `nonbyolimitmonthly`), enforced on system-token execution paths
- boundary documentation in code structure

### Responsibility split

Provider responsibilities:

- advertise supported AI actions to Moodle
- collect provider instance configuration
- decide whether a request can fall back to a system token
- attach authentication headers at runtime

Vault responsibilities:

- persist encrypted user tokens
- expose admin settings and user-facing token management UI
- store payer-aware usage ledger records
- provide shared token lookup helpers to the provider

### Deliberately deferred

The following are left for the next implementation phase:

- user settings navigation integration
- provider action processors and API client implementation
- privacy export and deletion flows for vault data
- adhoc and scheduled task handling

### Encryption setup

Token storage now requires one of the following secrets before saves will succeed:

- environment variable `MOODLE_AI_TOKEN_VAULT_KEY`
- config.php value `$CFG->local_aitokenvault_key`

The current implementation uses AES-256-GCM via OpenSSL and refuses to persist tokens if no secret is configured.

## Operations

Operational and support procedures are documented in `OPERATIONS_RUNBOOK.md`.

### Notes

- `db/services.php` is not added yet because no web service surface is required in the current scaffold.
- The provider requires Moodle 5.0+ and therefore uses hook-based instance settings.