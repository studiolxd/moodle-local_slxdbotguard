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
 * Cloudflare Turnstile: the widget container and the server-side verification of its response.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class turnstile {
    /** @var string Siteverify endpoint. */
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    /** @var string Field the widget adds to the form with its response. */
    public const RESPONSE_FIELD = 'cf-turnstile-response';

    /** @var string Id of the element the AMD module renders the widget into. */
    public const CONTAINER_ID = 'local-slxdbotguard-turnstile';

    /** @var int Maximum length of a response, as documented by Cloudflare. */
    public const MAX_RESPONSE_LENGTH = 2048;

    /** @var int Seconds to wait for Cloudflare. */
    public const TIMEOUT = 10;

    /** @var string Cloudflare accepted the response. */
    public const RESULT_PASS = 'pass';

    /** @var string No response was sent. */
    public const RESULT_MISSING = 'missing';

    /** @var string Cloudflare rejected the response (invalid, expired, already used or for another action). */
    public const RESULT_FAILED = 'failed';

    /** @var string Cloudflare could not be reached or answered with an error of its own. */
    public const RESULT_UNAVAILABLE = 'unavailable';

    /**
     * Returns the site key.
     *
     * @return string
     */
    public static function get_site_key(): string {
        return trim((string) get_config('local_slxdbotguard', 'sitekey'));
    }

    /**
     * Returns the secret key.
     *
     * @return string
     */
    private static function get_secret_key(): string {
        return trim((string) get_config('local_slxdbotguard', 'secretkey'));
    }

    /**
     * Whether both keys are set (otherwise Turnstile is off and only the local checks run).
     *
     * @return bool
     */
    public static function is_configured(): bool {
        return self::get_site_key() !== '' && self::get_secret_key() !== '';
    }

    /**
     * Whether submissions are let through when Cloudflare cannot be reached.
     *
     * @return bool
     */
    public static function fails_open(): bool {
        return (bool) get_config('local_slxdbotguard', 'failopen');
    }

    /**
     * Returns the HTML of the element the widget is rendered into.
     *
     * @return string
     */
    public static function get_container_html(): string {
        return \html_writer::div('', 'local-slxdbotguard-turnstile', ['id' => self::CONTAINER_ID]);
    }

    /**
     * Verifies a response with Cloudflare.
     *
     * @param string $response Response the widget added to the form.
     * @param string $action Expected action: the form (one of the guard::FORM_* constants).
     * @return string One of the RESULT_* constants.
     */
    public static function verify(string $response, string $action): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        if ($response === '') {
            return self::RESULT_MISSING;
        }
        if (strlen($response) > self::MAX_RESPONSE_LENGTH) {
            return self::RESULT_FAILED;
        }

        $curl = new \curl(['timeout' => self::TIMEOUT]);
        $body = $curl->post(self::VERIFY_URL, [
            'secret' => self::get_secret_key(),
            'response' => $response,
            'remoteip' => getremoteaddr(),
        ]);
        if ($curl->get_errno() || !is_string($body) || $body === '') {
            return self::RESULT_UNAVAILABLE;
        }

        $result = json_decode($body, true);
        if (!is_array($result) || !array_key_exists('success', $result)) {
            return self::RESULT_UNAVAILABLE;
        }
        if (empty($result['success'])) {
            $codes = (array) ($result['error-codes'] ?? []);
            return in_array('internal-error', $codes, true) ? self::RESULT_UNAVAILABLE : self::RESULT_FAILED;
        }
        // A response issued for another form of the site is not valid for this one.
        if (!empty($result['action']) && $result['action'] !== $action) {
            return self::RESULT_FAILED;
        }
        return self::RESULT_PASS;
    }
}
