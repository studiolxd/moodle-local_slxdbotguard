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
use PHPUnit\Framework\Attributes\DataProvider;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Tests for the Turnstile verification.
 *
 * Cloudflare is never called: the responses of siteverify are mocked with \curl::mock_response().
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdbotguard\turnstile
 */
#[CoversClass(turnstile::class)]
final class turnstile_test extends \advanced_testcase {
    /**
     * Turnstile is only configured with both keys.
     */
    public function test_is_configured(): void {
        $this->resetAfterTest();

        $this->assertFalse(turnstile::is_configured());
        set_config('sitekey', '1x00000000000000000000AA', 'local_slxdbotguard');
        $this->assertFalse(turnstile::is_configured());
        set_config('secretkey', '1x0000000000000000000000000000000AA', 'local_slxdbotguard');
        $this->assertTrue(turnstile::is_configured());
        $this->assertSame('1x00000000000000000000AA', turnstile::get_site_key());
    }

    /**
     * An empty response is missing and an oversized one fails, without calling Cloudflare.
     */
    public function test_local_results(): void {
        $this->resetAfterTest();
        // A mocked response left in the queue would show that Cloudflare was called.
        \curl::mock_response('unused');

        $this->assertSame(turnstile::RESULT_MISSING, turnstile::verify('', guard::FORM_SIGNUP));
        $this->assertSame(turnstile::RESULT_FAILED, turnstile::verify(str_repeat('a', 2049), guard::FORM_SIGNUP));

        $this->assertSame('unused', (new \curl())->get('https://example.com/'));
    }

    /**
     * Returns siteverify answers and the expected results.
     *
     * @return array
     */
    public static function verify_provider(): array {
        return [
            'success' => [['success' => true, 'action' => 'signup', 'hostname' => 'example.com'], turnstile::RESULT_PASS],
            'success without action' => [['success' => true], turnstile::RESULT_PASS],
            'action of another form' => [['success' => true, 'action' => 'forgotpassword'], turnstile::RESULT_FAILED],
            'invalid response' => [
                ['success' => false, 'error-codes' => ['invalid-input-response']],
                turnstile::RESULT_FAILED,
            ],
            'already used' => [['success' => false, 'error-codes' => ['timeout-or-duplicate']], turnstile::RESULT_FAILED],
            'cloudflare error' => [['success' => false, 'error-codes' => ['internal-error']], turnstile::RESULT_UNAVAILABLE],
            'not json' => ['<html>Bad gateway</html>', turnstile::RESULT_UNAVAILABLE],
            'json without success' => [['foo' => 'bar'], turnstile::RESULT_UNAVAILABLE],
        ];
    }

    /**
     * The answer of siteverify is turned into a result.
     *
     * @param array|string $answer Answer of siteverify (an array is encoded as JSON).
     * @param string $expected Expected result.
     */
    #[DataProvider('verify_provider')]
    public function test_verify(array|string $answer, string $expected): void {
        $this->resetAfterTest();
        set_config('sitekey', '1x00000000000000000000AA', 'local_slxdbotguard');
        set_config('secretkey', '1x0000000000000000000000000000000AA', 'local_slxdbotguard');

        \curl::mock_response(is_array($answer) ? json_encode($answer) : $answer);
        $this->assertSame($expected, turnstile::verify('token', guard::FORM_SIGNUP));
    }

    /**
     * The container has the id the AMD module looks for.
     */
    public function test_container_html(): void {
        $this->assertStringContainsString('id="' . turnstile::CONTAINER_ID . '"', turnstile::get_container_html());
    }
}
