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

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(form_timer::class)]
/**
 * Tests for the form timer.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdbotguard\form_timer
 */
final class form_timer_test extends \advanced_testcase {
    /**
     * A token older than the minimum time is valid.
     */
    public function test_valid_token(): void {
        $this->resetAfterTest();
        set_config('mintime', 3, 'local_slxdbotguard');

        $token = form_timer::create_token(1000);
        $this->assertNull(form_timer::check($token, 1003));
        $this->assertNull(form_timer::check($token, 5000));
    }

    /**
     * A token sent before the minimum time is flagged; with no minimum time it is not.
     */
    public function test_too_fast(): void {
        $this->resetAfterTest();
        set_config('mintime', 3, 'local_slxdbotguard');

        $token = form_timer::create_token(1000);
        $this->assertSame(form_timer::REASON_TOO_FAST, form_timer::check($token, 1002));

        set_config('mintime', 0, 'local_slxdbotguard');
        $this->assertNull(form_timer::check($token, 1000));
    }

    /**
     * A missing token is flagged.
     */
    public function test_missing_token(): void {
        $this->resetAfterTest();
        $this->assertSame(form_timer::REASON_MISSING, form_timer::check(''));
    }

    /**
     * Malformed tokens and tokens with a forged time or signature are flagged.
     */
    public function test_invalid_tokens(): void {
        $this->resetAfterTest();
        set_config('mintime', 0, 'local_slxdbotguard');

        $token = form_timer::create_token(1000);
        [, $signature] = explode('.', $token);

        $this->assertSame(form_timer::REASON_INVALID, form_timer::check('1000', 2000));
        $this->assertSame(form_timer::REASON_INVALID, form_timer::check('abc.' . $signature, 2000));
        $this->assertSame(form_timer::REASON_INVALID, form_timer::check('900.' . $signature, 2000));
        $this->assertSame(form_timer::REASON_INVALID, form_timer::check('1000.' . str_repeat('0', 64), 2000));
    }

    /**
     * Tokens are signed with a secret of the site, created the first time: another site cannot forge them.
     */
    public function test_secret_is_per_site(): void {
        $this->resetAfterTest();
        set_config('mintime', 0, 'local_slxdbotguard');

        $this->assertFalse(get_config('local_slxdbotguard', 'secret'));
        $token = form_timer::create_token(1000);
        $this->assertSame(64, strlen(get_config('local_slxdbotguard', 'secret')));
        $this->assertNull(form_timer::check($token, 1000));

        set_config('secret', random_string(64), 'local_slxdbotguard');
        $this->assertSame(form_timer::REASON_INVALID, form_timer::check($token, 1000));
    }
}
