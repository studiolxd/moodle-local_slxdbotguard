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
 * Admin settings of local_slxdbotguard.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_slxdbotguard\guard;

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_slxdbotguard', get_string('pluginname', 'local_slxdbotguard'));
    if ($ADMIN->fulltree) {
        // Protected forms.
        $settings->add(new admin_setting_heading(
            'local_slxdbotguard/formsheading',
            get_string('formsheading', 'local_slxdbotguard'),
            get_string('formsheading_desc', 'local_slxdbotguard')
        ));
        foreach (guard::get_forms() as $form) {
            $settings->add(new admin_setting_configcheckbox(
                'local_slxdbotguard/protect' . $form,
                get_string('protect' . $form, 'local_slxdbotguard'),
                get_string('protect' . $form . '_desc', 'local_slxdbotguard'),
                1
            ));
        }
        $settings->add(new admin_setting_configselect(
            'local_slxdbotguard/mode',
            get_string('mode', 'local_slxdbotguard'),
            get_string('mode_desc', 'local_slxdbotguard'),
            guard::MODE_ENFORCE,
            [
                guard::MODE_ENFORCE => get_string('modeenforce', 'local_slxdbotguard'),
                guard::MODE_LOG => get_string('modelog', 'local_slxdbotguard'),
            ]
        ));

        // Local checks.
        $settings->add(new admin_setting_heading(
            'local_slxdbotguard/localheading',
            get_string('localheading', 'local_slxdbotguard'),
            ''
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_slxdbotguard/honeypot',
            get_string('honeypot', 'local_slxdbotguard'),
            get_string('honeypot_desc', 'local_slxdbotguard'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_slxdbotguard/mintime',
            get_string('mintime', 'local_slxdbotguard'),
            get_string('mintime_desc', 'local_slxdbotguard'),
            3,
            PARAM_INT,
            4
        ));

        // Cloudflare Turnstile.
        $settings->add(new admin_setting_heading(
            'local_slxdbotguard/turnstileheading',
            get_string('turnstileheading', 'local_slxdbotguard'),
            get_string('turnstileheading_desc', 'local_slxdbotguard')
        ));
        $settings->add(new admin_setting_configtext(
            'local_slxdbotguard/sitekey',
            get_string('sitekey', 'local_slxdbotguard'),
            get_string('sitekey_desc', 'local_slxdbotguard'),
            '',
            PARAM_RAW_TRIMMED
        ));
        $settings->add(new admin_setting_configpasswordunmask(
            'local_slxdbotguard/secretkey',
            get_string('secretkey', 'local_slxdbotguard'),
            get_string('secretkey_desc', 'local_slxdbotguard'),
            ''
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_slxdbotguard/failopen',
            get_string('failopen', 'local_slxdbotguard'),
            get_string('failopen_desc', 'local_slxdbotguard'),
            1
        ));
    }
    $ADMIN->add('localplugins', $settings);
}
