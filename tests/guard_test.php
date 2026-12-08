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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversFunction;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/login/lib.php');
require_once($CFG->dirroot . '/login/signup_form.php');
require_once($CFG->dirroot . '/login/forgot_password_form.php');
require_once($CFG->dirroot . '/local/slxdbotguard/lib.php');

/**
 * Tests for the guard: the checks added to the forms and their validation.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_slxdbotguard\guard
 * @covers     \local_slxdbotguard\honeypot
 * @covers     \local_slxdbotguard\event\bot_detected
 */
#[CoversClass(guard::class)]
#[CoversClass(honeypot::class)]
#[CoversClass(bot_detected::class)]
#[CoversFunction('local_slxdbotguard_extend_signup_form')]
#[CoversFunction('local_slxdbotguard_validate_extend_signup_form')]
#[CoversFunction('local_slxdbotguard_extend_forgot_password_form')]
#[CoversFunction('local_slxdbotguard_validate_extend_forgot_password_form')]
final class guard_test extends \advanced_testcase {
    /**
     * @var string Public dummy site key published by Cloudflare for testing (always passes); not a credential.
     * See https://developers.cloudflare.com/turnstile/troubleshooting/testing/
     */
    private const TEST_SITE_KEY = '1x00000000000000000000AA';

    /**
     * @var string Public dummy secret key published by Cloudflare for testing (always passes); not a credential.
     * See https://developers.cloudflare.com/turnstile/troubleshooting/testing/
     */
    private const TEST_SECRET_KEY = '1x0000000000000000000000000000000AA';

    /**
     * Sets the default settings (as installed) and a minimum time that the tests do not have to wait for.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('mintime', 0, 'local_slxdbotguard');
    }

    /**
     * Returns the submitted data of a person (the honeypot empty) and puts a valid token in the request.
     *
     * @return array
     */
    private function get_valid_data(): array {
        $token = form_timer::create_token();
        $_POST[form_timer::FIELD] = $token;
        return [
            'email' => 'person@example.com',
            honeypot::FIELD => '',
            form_timer::FIELD => $token,
        ];
    }

    /**
     * Removes the token from the request.
     */
    protected function tearDown(): void {
        unset($_POST[form_timer::FIELD]);
        parent::tearDown();
    }

    /**
     * A submission without the token is flagged even though the form fills the field in with its default (a fresh
     * token): the token is read from the request.
     */
    public function test_token_is_read_from_the_request(): void {
        $sink = $this->redirectEvents();

        $data = [honeypot::FIELD => '', form_timer::FIELD => form_timer::create_token()];
        $this->assertNotEmpty(local_slxdbotguard_validate_extend_signup_form($data));
        $this->assertSame('timer_missing', $sink->get_events()[0]->other['reasons']);
    }

    /**
     * Sets the Turnstile test keys.
     */
    private function configure_turnstile(): void {
        set_config('sitekey', self::TEST_SITE_KEY, 'local_slxdbotguard');
        set_config('secretkey', self::TEST_SECRET_KEY, 'local_slxdbotguard');
    }

    /**
     * Returns the MoodleQuickForm of a moodleform (protected property).
     *
     * @param \moodleform $form The form.
     * @return \MoodleQuickForm
     */
    private function get_quickform(\moodleform $form): \MoodleQuickForm {
        return (new \ReflectionProperty($form, '_form'))->getValue($form);
    }

    /**
     * The settings protect both forms, with the honeypot, enforcing, by default.
     */
    public function test_defaults(): void {
        $this->assertTrue(guard::is_enabled_for(guard::FORM_SIGNUP));
        $this->assertTrue(guard::is_enabled_for(guard::FORM_FORGOTPASSWORD));
        $this->assertFalse(guard::is_enabled_for('login'));
        $this->assertTrue(guard::is_enforced());
        $this->assertTrue(honeypot::is_enabled());
        $this->assertTrue(turnstile::fails_open());
        $this->assertFalse(turnstile::is_configured());
    }

    /**
     * Core's sign-up form gets the checks.
     */
    public function test_signup_form_is_extended(): void {
        global $CFG;
        $CFG->registerauth = 'email';

        $mform = $this->get_quickform(new \login_signup_form(null, null, 'post', '', ['autocomplete' => 'on']));
        $this->assertTrue($mform->elementExists(honeypot::FIELD));
        $this->assertTrue($mform->elementExists(form_timer::FIELD));
        $this->assertTrue($mform->elementExists(guard::FIELD_CHALLENGE));
    }

    /**
     * Core's forgotten password form gets the checks, with the Turnstile container when the keys are set.
     */
    public function test_forgot_password_form_is_extended(): void {
        $this->configure_turnstile();

        $mform = $this->get_quickform(new \login_forgot_password_form());
        $this->assertTrue($mform->elementExists(honeypot::FIELD));
        $this->assertTrue($mform->elementExists(form_timer::FIELD));
        $this->assertStringContainsString(
            turnstile::CONTAINER_ID,
            $mform->getElement(guard::FIELD_CHALLENGE)->toHtml()
        );
    }

    /**
     * A form that is not protected is not changed and its submissions are not checked.
     */
    public function test_disabled_form(): void {
        set_config('protectsignup', 0, 'local_slxdbotguard');

        $mform = new \MoodleQuickForm('signup', 'post', '');
        local_slxdbotguard_extend_signup_form($mform);
        $this->assertFalse($mform->elementExists(guard::FIELD_CHALLENGE));

        $this->assertSame([], local_slxdbotguard_validate_extend_signup_form([honeypot::FIELD => 'spam']));
    }

    /**
     * Without the honeypot setting the field is not added nor checked.
     */
    public function test_honeypot_disabled(): void {
        set_config('honeypot', 0, 'local_slxdbotguard');

        $mform = new \MoodleQuickForm('signup', 'post', '');
        local_slxdbotguard_extend_signup_form($mform);
        $this->assertFalse($mform->elementExists(honeypot::FIELD));

        $data = [honeypot::FIELD => 'spam'] + $this->get_valid_data();
        $this->assertSame([], guard::check(guard::FORM_SIGNUP, $data, ''));
    }

    /**
     * A person passes the local checks.
     */
    public function test_person_passes(): void {
        $sink = $this->redirectEvents();
        $this->assertSame([], local_slxdbotguard_validate_extend_signup_form($this->get_valid_data()));
        $this->assertSame([], local_slxdbotguard_validate_extend_forgot_password_form($this->get_valid_data()));
        $this->assertSame(0, $sink->count());
    }

    /**
     * A bot is rejected with a generic message on the challenge and logged.
     */
    public function test_bot_is_rejected_and_logged(): void {
        $sink = $this->redirectEvents();

        $data = [honeypot::FIELD => 'https://casino.example', form_timer::FIELD => ''];
        $errors = guard::validate_form(guard::FORM_SIGNUP, $data, '');
        $this->assertSame([guard::FIELD_CHALLENGE => get_string('verificationfailed', 'local_slxdbotguard')], $errors);

        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(bot_detected::class, $event);
        $this->assertSame(guard::FORM_SIGNUP, $event->other['form']);
        $this->assertSame('honeypot,timer_missing', $event->other['reasons']);
        $this->assertTrue($event->other['enforced']);
        $this->assertStringContainsString('rejected', $event->get_description());
    }

    /**
     * In log only mode a bot is logged and let through.
     */
    public function test_log_only_mode(): void {
        set_config('mode', guard::MODE_LOG, 'local_slxdbotguard');
        $sink = $this->redirectEvents();

        $data = [honeypot::FIELD => 'spam'] + $this->get_valid_data();
        $this->assertSame([], guard::validate_form(guard::FORM_FORGOTPASSWORD, $data, ''));

        $events = $sink->get_events();
        $this->assertCount(1, $events);
        $this->assertFalse(reset($events)->other['enforced']);
        $this->assertSame(guard::FORM_FORGOTPASSWORD, reset($events)->other['form']);
    }

    /**
     * With Turnstile on, a missing response asks the person to complete it.
     */
    public function test_turnstile_missing(): void {
        $this->configure_turnstile();

        $errors = guard::validate_form(guard::FORM_SIGNUP, $this->get_valid_data(), '');
        $this->assertSame([guard::FIELD_CHALLENGE => get_string('turnstilemissing', 'local_slxdbotguard')], $errors);
    }

    /**
     * With Turnstile on, the response is verified with Cloudflare.
     */
    public function test_turnstile_verified(): void {
        $this->configure_turnstile();

        \curl::mock_response(json_encode(['success' => true, 'action' => 'signup']));
        $this->assertSame([], guard::validate_form(guard::FORM_SIGNUP, $this->get_valid_data(), 'token'));

        \curl::mock_response(json_encode(['success' => false, 'error-codes' => ['invalid-input-response']]));
        $this->assertSame(
            [guard::REASON_TURNSTILE_FAILED],
            guard::check(guard::FORM_SIGNUP, $this->get_valid_data(), 'token')
        );
    }

    /**
     * Cloudflare is not called once a local check has flagged the submission.
     */
    public function test_turnstile_skipped_after_local_check(): void {
        $this->configure_turnstile();
        \curl::mock_response('unused');

        $data = [honeypot::FIELD => 'spam'] + $this->get_valid_data();
        $this->assertSame([guard::REASON_HONEYPOT], guard::check(guard::FORM_SIGNUP, $data, 'token'));
        $this->assertSame('unused', (new \curl())->get('https://example.com/'));
    }

    /**
     * When Cloudflare is unreachable the submission passes, unless the guard fails closed.
     */
    public function test_turnstile_unavailable(): void {
        $this->configure_turnstile();

        \curl::mock_response('<html>Bad gateway</html>');
        $this->assertSame([], guard::check(guard::FORM_SIGNUP, $this->get_valid_data(), 'token'));

        set_config('failopen', 0, 'local_slxdbotguard');
        \curl::mock_response('<html>Bad gateway</html>');
        $this->assertSame(
            [guard::REASON_TURNSTILE_UNAVAILABLE],
            guard::check(guard::FORM_SIGNUP, $this->get_valid_data(), 'token')
        );
    }
}
