<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for local_slxdbotguard.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['eventbotdetected'] = 'Bot detected in a form';
$string['failopen'] = 'Let submissions through if Cloudflare is unreachable';
$string['failopen_desc'] = 'When Cloudflare cannot be reached to verify the challenge, let the submission through (the local checks still apply) instead of rejecting it. Rejecting it would lock everyone out of signing up while Cloudflare is down.';
$string['formsheading'] = 'Protected forms';
$string['formsheading_desc'] = 'Forms that get the checks. Flagged submissions are logged in the standard log (event "Bot detected in a form").';
$string['honeypot'] = 'Honeypot';
$string['honeypot_desc'] = 'Adds a field that people never see and that simple bots fill in. A submission with this field filled in is flagged.';
$string['honeypotlabel'] = 'Website';
$string['localheading'] = 'Local checks';
$string['mintime'] = 'Minimum time to fill in the form';
$string['mintime_desc'] = 'Seconds between showing the form and sending it below which the submission is flagged. Submissions that do not come from the form shown by the site (without its signed token) are always flagged. 0: only the token is checked.';
$string['mode'] = 'Mode';
$string['mode_desc'] = 'Reject flagged submissions, or only log them and let them through, to see what would be rejected before enforcing the checks.';
$string['modeenforce'] = 'Reject and log';
$string['modelog'] = 'Log only';
$string['pluginname'] = 'Bot guard';
$string['privacy:metadata:cloudflareturnstile'] = 'To tell people from bots, the Cloudflare Turnstile challenge collects data from the browser and the site sends the response of the challenge to Cloudflare to verify it.';
$string['privacy:metadata:cloudflareturnstile:browserdata'] = 'Data about the browser and how it interacts with the challenge, collected by the Turnstile widget.';
$string['privacy:metadata:cloudflareturnstile:ipaddress'] = 'The IP address of the person who sends the form.';
$string['protectforgotpassword'] = 'Forgotten password form';
$string['protectforgotpassword_desc'] = 'Adds the checks to the forgotten password form (login/forgot_password.php).';
$string['protectsignup'] = 'Sign-up form';
$string['protectsignup_desc'] = 'Adds the checks to the sign-up form (login/signup.php), shown when email-based self-registration is enabled.';
$string['secretkey'] = 'Secret key';
$string['secretkey_desc'] = 'Secret key of the Turnstile widget, used to verify the responses with Cloudflare.';
$string['sitekey'] = 'Site key';
$string['sitekey_desc'] = 'Site key of the Turnstile widget.';
$string['turnstileheading'] = 'Cloudflare Turnstile';
$string['turnstileheading_desc'] = 'Turnstile is on when both keys are set; without them only the local checks run. Create a widget in the Cloudflare dashboard (Turnstile), in Managed mode, with the hostname of the site. For a development site use the test keys of Cloudflare: site key 1x00000000000000000000AA and secret key 1x0000000000000000000000000000000AA always pass; secret key 2x0000000000000000000000000000000AA always fails.';
$string['turnstilemissing'] = 'Complete the verification before continuing.';
$string['verificationfailed'] = 'We could not verify that the form was sent by a person. Please try again.';
