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

namespace local_slxdbotguard;

use local_slxdbotguard\event\bot_detected;

/**
 * Adds the bot checks to the protected forms and validates them.
 *
 * The checks run from the cheapest to the most expensive (honeypot, form timer, Turnstile) and the remote Turnstile
 * verification is skipped once a local check has already flagged the submission.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class guard {
    /** @var string Sign-up form (login/signup.php). */
    public const FORM_SIGNUP = 'signup';

    /** @var string Forgotten password form (login/forgot_password.php). */
    public const FORM_FORGOTPASSWORD = 'forgotpassword';

    /** @var string Static element that holds the Turnstile widget and shows the errors of the checks. */
    public const FIELD_CHALLENGE = 'slxdbotguard_challenge';

    /** @var string Rejects and logs flagged submissions. */
    public const MODE_ENFORCE = 'enforce';

    /** @var string Only logs flagged submissions and lets them through, to try the checks before enforcing them. */
    public const MODE_LOG = 'log';

    /** @var string Reason: the honeypot field was filled in. */
    public const REASON_HONEYPOT = 'honeypot';

    /** @var string Reason: the Turnstile response is missing. */
    public const REASON_TURNSTILE_MISSING = 'turnstile_missing';

    /** @var string Reason: Cloudflare rejected the Turnstile response. */
    public const REASON_TURNSTILE_FAILED = 'turnstile_failed';

    /** @var string Reason: Cloudflare could not be reached and the guard fails closed. */
    public const REASON_TURNSTILE_UNAVAILABLE = 'turnstile_unavailable';

    /**
     * Returns the forms the plugin can protect.
     *
     * @return string[]
     */
    public static function get_forms(): array {
        return [self::FORM_SIGNUP, self::FORM_FORGOTPASSWORD];
    }

    /**
     * Whether the given form is protected.
     *
     * @param string $form One of the FORM_* constants.
     * @return bool
     */
    public static function is_enabled_for(string $form): bool {
        return in_array($form, self::get_forms(), true) && (bool) get_config('local_slxdbotguard', 'protect' . $form);
    }

    /**
     * Whether flagged submissions are rejected (true) or only logged (false).
     *
     * @return bool
     */
    public static function is_enforced(): bool {
        return get_config('local_slxdbotguard', 'mode') !== self::MODE_LOG;
    }

    /**
     * Adds the checks to a form.
     *
     * @param \MoodleQuickForm $mform The form.
     * @param string $form One of the FORM_* constants.
     */
    public static function extend_form(\MoodleQuickForm $mform, string $form): void {
        global $PAGE;

        if (!self::is_enabled_for($form)) {
            return;
        }

        if (honeypot::is_enabled()) {
            honeypot::add_to_form($mform);
        }
        form_timer::add_to_form($mform);

        $turnstile = turnstile::is_configured();
        $mform->addElement('static', self::FIELD_CHALLENGE, '', $turnstile ? turnstile::get_container_html() : '');
        if ($turnstile) {
            $PAGE->requires->js_call_amd('local_slxdbotguard/turnstile', 'init', [turnstile::get_site_key(), $form]);
        }
    }

    /**
     * Validates the checks of a submitted form, logs flagged submissions and, when enforcing, rejects them.
     *
     * @param string $form One of the FORM_* constants.
     * @param array $data Submitted data of the form.
     * @param string|null $turnstileresponse Turnstile response; null reads it from the request.
     * @return array Errors, keyed by element name.
     */
    public static function validate_form(string $form, array $data, ?string $turnstileresponse = null): array {
        if (!self::is_enabled_for($form)) {
            return [];
        }

        if ($turnstileresponse === null) {
            $turnstileresponse = optional_param(turnstile::RESPONSE_FIELD, '', PARAM_RAW_TRIMMED);
        }
        // The token is read from the request, not from the form data: when the field is not sent, the form falls back
        // to its default value, a fresh token, and a submission without it would look valid.
        $data[form_timer::FIELD] = form_timer::get_submitted_token();
        $reasons = self::check($form, $data, $turnstileresponse);
        if (!$reasons) {
            return [];
        }

        $enforced = self::is_enforced();
        bot_detected::create([
            'context' => \core\context\system::instance(),
            'other' => [
                'form' => $form,
                'reasons' => implode(',', $reasons),
                'enforced' => $enforced,
            ],
        ])->trigger();

        if (!$enforced) {
            return [];
        }

        // A person can only miss the Turnstile step; every other reason gets the same generic message, so the form
        // does not tell a bot which check it failed.
        $message = $reasons === [self::REASON_TURNSTILE_MISSING] ? 'turnstilemissing' : 'verificationfailed';
        return [self::FIELD_CHALLENGE => get_string($message, 'local_slxdbotguard')];
    }

    /**
     * Runs the checks and returns why the submission looks like a bot (empty when it passes all of them).
     *
     * @param string $form One of the FORM_* constants.
     * @param array $data Submitted data of the form.
     * @param string $turnstileresponse Turnstile response.
     * @return string[] REASON_* constants and form_timer reasons.
     */
    public static function check(string $form, array $data, string $turnstileresponse): array {
        $reasons = [];

        if (honeypot::is_enabled() && honeypot::is_filled($data)) {
            $reasons[] = self::REASON_HONEYPOT;
        }

        $timer = form_timer::check((string) ($data[form_timer::FIELD] ?? ''));
        if ($timer !== null) {
            $reasons[] = $timer;
        }

        // The remote check is only worth a request when the local ones have passed.
        if (!$reasons && turnstile::is_configured()) {
            $result = turnstile::verify($turnstileresponse, $form);
            if ($result === turnstile::RESULT_MISSING) {
                $reasons[] = self::REASON_TURNSTILE_MISSING;
            } else if ($result === turnstile::RESULT_FAILED) {
                $reasons[] = self::REASON_TURNSTILE_FAILED;
            } else if ($result === turnstile::RESULT_UNAVAILABLE && !turnstile::fails_open()) {
                $reasons[] = self::REASON_TURNSTILE_UNAVAILABLE;
            }
        }

        return $reasons;
    }
}
