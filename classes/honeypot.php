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
 * Honeypot: a text field that people never see and simple bots fill in.
 *
 * The field is hidden with display: none (styles.css), so it is out of sight, out of the tab order and out of the
 * accessibility tree; browsers and password managers do not autofill hidden fields.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class honeypot {
    /** @var string Name of the honeypot field: a plausible one, so that bots fill it in. */
    public const FIELD = 'slxdbotguard_website';

    /**
     * Whether the honeypot is enabled.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return (bool) get_config('local_slxdbotguard', 'honeypot');
    }

    /**
     * Adds the honeypot field to a form.
     *
     * @param \MoodleQuickForm $mform The form.
     */
    public static function add_to_form(\MoodleQuickForm $mform): void {
        $mform->addElement('text', self::FIELD, get_string('honeypotlabel', 'local_slxdbotguard'), [
            'autocomplete' => 'off',
            'tabindex' => '-1',
        ]);
        $mform->setType(self::FIELD, PARAM_RAW_TRIMMED);
    }

    /**
     * Whether the honeypot field was filled in.
     *
     * @param array $data Submitted data of the form.
     * @return bool
     */
    public static function is_filled(array $data): bool {
        return trim((string) ($data[self::FIELD] ?? '')) !== '';
    }
}
