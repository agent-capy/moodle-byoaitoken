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

$string['pluginname'] = 'BYO token router provider';
$string['privacy:metadata'] = 'The BYO token router provider does not persist personal data directly.';
$string['byotokenrouter:usesystemtoken'] = 'Use system AI token fallback';
$string['allowfallback'] = 'Allow fallback to system token';
$string['allowfallback_help'] = 'Enable controlled fallback to the provider instance system token when the request policy permits it.';
$string['defaultmodel'] = 'Default text model';
$string['defaultmodel_help'] = 'Default model used by text actions when no action-specific override is provided.';
$string['err:actionnotpermitted'] = 'This AI action is not permitted for the current placement.';
$string['err:capabilityrequired'] = 'You are not permitted to use AI features in this context.';
$string['err:nonbyousagelimit'] = 'Your AI usage limit for non-BYO access has been reached.';
$string['err:policyrequired'] = 'AI usage policy must be accepted before this request can run.';
$string['err:tokenmissing'] = 'No valid user token is available, and system fallback is not permitted for this request.';
$string['err:systemfallbacknotpermitted'] = 'No user token is available, and this request is not permitted to fall back to a system token.';
$string['err:systemendpoint'] = 'The endpoint must use HTTPS.';
$string['systemendpoint'] = 'System endpoint URL';
$string['systemendpoint_help'] = 'Optional API endpoint used when this provider instance executes with a system-owned token.';
$string['systemtoken'] = 'System token';
$string['systemtoken_help'] = 'Fallback token for system-owned AI executions. User-owned tokens are resolved by the companion vault plugin.';
