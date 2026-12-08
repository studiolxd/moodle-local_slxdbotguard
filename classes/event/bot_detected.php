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

namespace local_slxdbotguard\event;

/**
 * A submission of a protected form was flagged as a bot.
 *
 * @property-read array $other {
 *      - string form: the form (one of the guard::FORM_* constants).
 *      - string reasons: comma separated reasons.
 *      - bool enforced: whether the submission was rejected (false in log only mode).
 * }
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class bot_detected extends \core\event\base {
    /**
     * Initialises the event.
     */
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Returns the localised name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventbotdetected', 'local_slxdbotguard');
    }

    /**
     * Returns the non-localised description of the event.
     *
     * @return string
     */
    public function get_description() {
        $outcome = $this->other['enforced'] ? 'rejected' : 'let through (log only mode)';
        return "A submission of the '{$this->other['form']}' form was flagged as a bot ({$this->other['reasons']}) " .
            "and {$outcome}.";
    }

    /**
     * Validates the data of the event.
     *
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['form', 'reasons', 'enforced'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '{$key}' value must be set in other.");
            }
        }
    }

    /**
     * The other data holds no ids, nothing to map on restore.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
