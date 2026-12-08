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

/**
 * Form timer: a signed timestamp of when the form was shown.
 *
 * It rejects submissions that come without a valid token (posted straight to the script, without loading the form)
 * and, when a minimum time is set, those sent faster than a person can fill the form in.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class form_timer {
    /** @var string Name of the hidden field with the token. */
    public const FIELD = 'slxdbotguard_ts';

    /** @var string Reason: the token is missing. */
    public const REASON_MISSING = 'timer_missing';

    /** @var string Reason: the token is malformed or its signature does not match. */
    public const REASON_INVALID = 'timer_invalid';

    /** @var string Reason: the form was sent before the minimum time. */
    public const REASON_TOO_FAST = 'timer_too_fast';

    /**
     * Minimum number of seconds between showing the form and sending it (0: only the token is checked).
     *
     * @return int
     */
    public static function get_min_time(): int {
        return max(0, (int) get_config('local_slxdbotguard', 'mintime'));
    }

    /**
     * Adds the hidden token to a form.
     *
     * The token is the default value of the field, so a form shown again after a validation error keeps the time it
     * was first shown.
     *
     * @param \MoodleQuickForm $mform The form.
     */
    public static function add_to_form(\MoodleQuickForm $mform): void {
        $mform->addElement('hidden', self::FIELD, self::create_token());
        $mform->setType(self::FIELD, PARAM_RAW_TRIMMED);
    }

    /**
     * Returns the token sent with the request (empty when it was not sent).
     *
     * @return string
     */
    public static function get_submitted_token(): string {
        return (string) optional_param(self::FIELD, '', PARAM_RAW_TRIMMED);
    }

    /**
     * Creates a token for the given time.
     *
     * @param int|null $time Unix time; null for now.
     * @return string "<time>.<hmac>"
     */
    public static function create_token(?int $time = null): string {
        $time = $time ?? time();
        return $time . '.' . self::sign($time);
    }

    /**
     * Checks a submitted token.
     *
     * @param string $token Submitted token.
     * @param int|null $now Unix time; null for now.
     * @return string|null One of the REASON_* constants, or null when the token is valid and old enough.
     */
    public static function check(string $token, ?int $now = null): ?string {
        if ($token === '') {
            return self::REASON_MISSING;
        }
        if (!preg_match('/^(\d{1,12})\.([0-9a-f]{64})$/', $token, $matches)) {
            return self::REASON_INVALID;
        }
        $time = (int) $matches[1];
        if (!hash_equals(self::sign($time), $matches[2])) {
            return self::REASON_INVALID;
        }
        if (($now ?? time()) - $time < self::get_min_time()) {
            return self::REASON_TOO_FAST;
        }
        return null;
    }

    /**
     * Signs a time with the secret of the site.
     *
     * @param int $time Unix time.
     * @return string Hex HMAC-SHA256.
     */
    private static function sign(int $time): string {
        return hash_hmac('sha256', 'local_slxdbotguard:' . $time, self::get_secret());
    }

    /**
     * Returns the secret used to sign the tokens, creating it the first time.
     *
     * @return string
     */
    private static function get_secret(): string {
        $secret = (string) get_config('local_slxdbotguard', 'secret');
        if ($secret === '') {
            $secret = random_string(64);
            set_config('secret', $secret, 'local_slxdbotguard');
        }
        return $secret;
    }
}
