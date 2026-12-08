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
 * Callbacks of local_slxdbotguard.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_slxdbotguard\guard;

/**
 * Adds the bot checks to the sign-up form.
 *
 * Called by core_login_extend_signup_form() after the standard and custom profile fields, before the site policy
 * agreement and the buttons.
 *
 * @param MoodleQuickForm $mform Sign-up form.
 */
function local_slxdbotguard_extend_signup_form($mform): void {
    guard::extend_form($mform, guard::FORM_SIGNUP);
}

/**
 * Validates the bot checks of the sign-up form.
 *
 * @param array $data Submitted data of the form.
 * @return array Errors, keyed by element name.
 */
function local_slxdbotguard_validate_extend_signup_form($data): array {
    return guard::validate_form(guard::FORM_SIGNUP, (array) $data);
}

/**
 * Adds the bot checks to the forgotten password form.
 *
 * Called by core_login_extend_forgot_password_form() at the start of the form definition; the AMD module moves the
 * challenge next to the submit button.
 *
 * @param MoodleQuickForm $mform Forgotten password form.
 */
function local_slxdbotguard_extend_forgot_password_form($mform): void {
    guard::extend_form($mform, guard::FORM_FORGOTPASSWORD);
}

/**
 * Validates the bot checks of the forgotten password form.
 *
 * @param array $data Submitted data of the form.
 * @return array Errors, keyed by element name.
 */
function local_slxdbotguard_validate_extend_forgot_password_form($data): array {
    return guard::validate_form(guard::FORM_FORGOTPASSWORD, (array) $data);
}
