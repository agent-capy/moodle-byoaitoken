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

$string['pluginname'] = 'AI token vault';
$string['local/aitokenvault:useai'] = 'Use AI features through BYO token vault';
$string['apitoken'] = 'API token';
$string['apitoken_help'] = 'Enter the token issued by your external AI vendor. Leave this field blank when updating metadata only.';
$string['billingconsent'] = 'I understand that API usage billed through this token is my responsibility.';
$string['billingconsent_help'] = 'This consent is separate from Moodle AI usage policy acknowledgement and confirms responsibility for vendor-side charges.';
$string['billingnotice'] = 'Billing responsibility';
$string['billingnotice_desc'] = 'Requests sent with a personal token may incur charges from the external AI provider. This plugin does not move that responsibility to the Moodle site owner.';
$string['crypto:decryptfailed'] = 'Stored token decryption failed.';
$string['crypto:encryptfailed'] = 'Token encryption failed.';
$string['crypto:opensslmissing'] = 'OpenSSL support is required before tokens can be stored securely.';
$string['crypto:secretmissing'] = 'Set MOODLE_AI_TOKEN_VAULT_KEY or $CFG->local_aitokenvault_key before saving tokens.';
$string['currentstatus'] = 'Current status';
$string['deletetoken'] = 'Delete token';
$string['endpointurl'] = 'Endpoint URL';
$string['endpointurl_help'] = 'Optional custom endpoint for compatible APIs. Leave blank to use the provider default.';
$string['err:billingconsentrequired'] = 'You must confirm billing responsibility before saving a token.';
$string['err:endpointurl'] = 'Enter a valid endpoint URL.';
$string['err:tokenrequired'] = 'Enter an API token.';
$string['error:user:policyrequired'] = 'AI usage policy has not been accepted.';
$string['error:hint:policyrequired'] = 'Open the AI policy prompt, accept it, and retry the request.';
$string['error:user:capabilityrequired'] = 'You are not permitted to use AI features in this context.';
$string['error:hint:capabilityrequired'] = 'Ask your administrator to review role capability local/aitokenvault:useai.';
$string['error:user:nonbyousagelimit'] = 'Your AI usage limit for non-BYO access has been reached.';
$string['error:hint:nonbyousagelimit'] = 'Try again later, or register your own BYO token in preferences.';
$string['error:user:actionnotpermitted'] = 'This AI action is not permitted for the current placement.';
$string['error:hint:actionnotpermitted'] = 'Use an allowed action for this placement, or run from a placement that permits this action.';
$string['error:user:tokenmissing'] = 'No usable AI token is available for this request.';
$string['error:hint:tokenmissing'] = 'Register or update your personal token, or ask an administrator to permit and configure system fallback.';
$string['error:user:tokenrevoked'] = 'The configured AI token appears to be revoked or expired.';
$string['error:hint:tokenrevoked'] = 'Update the token in your preferences and test the connection again.';
$string['error:user:providerauthfailed'] = 'Authentication with the AI provider failed.';
$string['error:hint:providerauthfailed'] = 'Verify token validity and provider-side access settings, then retry.';
$string['error:user:endpointinvalid'] = 'The AI endpoint appears to be invalid or unreachable for this route.';
$string['error:hint:endpointinvalid'] = 'Check the endpoint URL format and path, then run a connection test.';
$string['error:user:modelmismatch'] = 'The selected model is not available for this provider configuration.';
$string['error:hint:modelmismatch'] = 'Choose a supported model in provider settings or request metadata.';
$string['error:user:quotaexceeded'] = 'The AI provider quota has been exceeded.';
$string['error:hint:quotaexceeded'] = 'Increase provider quota or wait for the billing window to reset.';
$string['error:user:ratelimit'] = 'The AI provider is rate-limiting requests.';
$string['error:hint:ratelimit'] = 'Wait briefly and retry, or reduce concurrent request volume.';
$string['error:user:providerservererror'] = 'The AI provider reported a temporary server error.';
$string['error:hint:providerservererror'] = 'Retry later. If this continues, check provider status and logs.';
$string['error:user:networkerror'] = 'A network error occurred while contacting the AI provider.';
$string['error:hint:networkerror'] = 'Check network connectivity and endpoint reachability, then retry.';
$string['error:user:invalidpayload'] = 'The request payload is incomplete or invalid.';
$string['error:hint:invalidpayload'] = 'Review required fields in the request payload and submit again.';
$string['error:user:unknown'] = 'The AI request failed with an unknown error.';
$string['error:hint:unknown'] = 'Check logs using request id and errortype, then retry if appropriate.';
$string['lastvalidatedat'] = 'Last validated';
$string['lastvalidationresult'] = 'Last validation result';
$string['nevervalidated'] = 'Not yet validated';
$string['organizationid'] = 'Organization';
$string['preferencesplaceholder'] = 'The token management UI scaffold is in place. Form implementation, validation, and encryption handling are the next phase.';
$string['preferencespage'] = 'AI token preferences';
$string['projectid'] = 'Project';
$string['providerfamily'] = 'Provider family';
$string['providerfamily:openai'] = 'OpenAI-compatible';
$string['settings:allowfallback'] = 'Allow system fallback';
$string['settings:allowfallback_desc'] = 'Permit explicitly configured requests to fall back to a system-managed token.';
$string['settings:restrictstudentai'] = 'Restrict student AI usage by capability';
$string['settings:restrictstudentai_desc'] = 'When enabled, users must have capability local/aitokenvault:useai in the request context to run AI features.';
$string['settings:defaultproviderfamily'] = 'Default provider family';
$string['settings:defaultproviderfamily_desc'] = 'Provider family to preselect when a user registers a token.';
$string['settings:enablebyotokens'] = 'Enable BYO tokens';
$string['settings:enablebyotokens_desc'] = 'Allow users to store and manage their own AI provider tokens.';
$string['settings:monthlysoftlimit'] = 'Monthly soft limit';
$string['settings:monthlysoftlimit_desc'] = 'Optional monthly soft limit for token usage monitoring. Use 0 to disable.';
$string['settings:nonbyolimitdaily'] = 'Non-BYO limit per 24 hours';
$string['settings:nonbyolimitdaily_desc'] = 'Maximum number of system-token AI requests per user in the last 24 hours. Use 0 to disable.';
$string['settings:nonbyolimitweekly'] = 'Non-BYO limit per 7 days';
$string['settings:nonbyolimitweekly_desc'] = 'Maximum number of system-token AI requests per user in the last 7 days. Use 0 to disable.';
$string['settings:nonbyolimitmonthly'] = 'Non-BYO limit per month';
$string['settings:nonbyolimitmonthly_desc'] = 'Maximum number of system-token AI requests per user in the current calendar month. Use 0 to disable.';
$string['settings:systemtoken'] = 'System batch token';
$string['settings:systemtoken_desc'] = 'Token used by the scheduled system batch request.';
$string['settings:systemendpoint'] = 'System batch endpoint URL';
$string['settings:systemendpoint_desc'] = 'Optional endpoint override for scheduled system batch calls.';
$string['settings:systemmodel'] = 'System batch model';
$string['settings:systemmodel_desc'] = 'Model name used for the scheduled system batch request.';
$string['settings:systembatchprompt'] = 'System batch prompt';
$string['settings:systembatchprompt_desc'] = 'Prompt text sent by the scheduled system batch health-check request.';
$string['savetoken'] = 'Save token';
$string['status:active'] = 'Active';
$string['status:invalid'] = 'Invalid';
$string['status:revoked'] = 'Revoked';
$string['status:untested'] = 'Untested';
$string['storedtoken'] = 'Stored token';
$string['task:system_batch'] = 'AI token vault system batch';
$string['task:user_originated'] = 'AI token vault user-originated request';
$string['testconnection'] = 'Test connection';
$string['taskrunner:invalidaction'] = 'Unsupported action in adhoc request payload.';
$string['taskrunner:originatormissing'] = 'Originator user is missing from adhoc request payload.';
$string['taskrunner:policyrequired'] = 'AI usage policy must be accepted before the queued request can run.';
$string['taskrunner:promptmissing'] = 'Prompt text is missing from adhoc request payload.';
$string['taskrunner:success'] = 'Adhoc AI request completed successfully.';
$string['taskrunner:tokendecryptfailed'] = 'Stored user token could not be decrypted for adhoc execution.';
$string['taskrunner:tokenmissing'] = 'No valid user token is available for adhoc execution.';
$string['tokendeleted'] = 'The stored token was deleted.';
$string['tokensaved'] = 'Token settings were saved.';
$string['validation:decrypterror'] = 'Could not read the stored token for connection testing.';
$string['validation:httpfailure'] = 'Connection test failed (HTTP {$a->status}): {$a->reason}';
$string['validation:networkerror'] = 'Connection test failed due to network or endpoint error: {$a}';
$string['validation:success'] = 'Connection test succeeded.';
$string['validation:tokenmissing'] = 'No token is available for connection testing.';
