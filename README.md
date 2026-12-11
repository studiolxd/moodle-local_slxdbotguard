# Bot guard (`local_slxdbotguard`)

Español: [README.es.md](README.es.md)

Moodle local plugin that protects the **sign-up form** (`login/signup.php`) and the **forgotten password form**
(`login/forgot_password.php`) against bots, without changing Moodle core. It combines three checks:

1. **Honeypot field**: a "Website" field that people do not see (`display: none`, out of the tab order and the
   accessibility tree) and that simple bots fill in.
2. **Signed time token**: the form carries a hidden field with the time it was shown, signed with HMAC. Submissions
   without a valid token (sent directly to the script, without loading the form) are rejected and, if a minimum time is
   set, so are those sent faster than a person can fill in the form.
3. **Cloudflare Turnstile**: Cloudflare's challenge, verified on the server (`siteverify`), checking that the response
   belongs to that same form (`action`).

The local checks run first: if they have already flagged the submission, Cloudflare is not called. Developed by Studio
LXD; it is generic (no texts or data from any organisation).

## Requirements

- Moodle 4.5 to 5.3 (`requires = 2024100700`, `supported = [405, 503]`) and PHP 8.1 or later (the minimum required by
  your Moodle version).
- No dependencies on other plugins.
- For Turnstile: a widget created in the Cloudflare dashboard, and outbound HTTPS from the server to
  `challenges.cloudflare.com`.

## Installation

1. Copy the folder to `local/slxdbotguard` (on Moodle 5.1 or later, `public/local/slxdbotguard`).
2. Run the upgrade: *Site administration > Notifications*, or `php admin/cli/upgrade.php`.
3. Enter the Turnstile keys (see below). Without them, the plugin already applies the honeypot and the time token.

## Configuration

*Site administration > Plugins > Local plugins > Bot guard*:

| Setting | Name | Default | What it does |
|---|---|---|---|
| Sign-up form | `protectsignup` | Yes | Adds the checks to the sign-up form. |
| Forgotten password form | `protectforgotpassword` | Yes | Adds the checks to the forgotten password form. |
| Mode | `mode` | Reject and log | `enforce` rejects flagged submissions; `log` only logs them and lets them through, to test before enforcing. |
| Honeypot | `honeypot` | Yes | Adds and checks the honeypot field. |
| Minimum time to fill in the form | `mintime` | 3 s | Below this, the submission is flagged. With 0, only a valid token is required. |
| Site key / Secret key | `sitekey` / `secretkey` | Empty | Turnstile is on when both are set. |
| Let submissions through if Cloudflare is unreachable | `failopen` | Yes | If the response cannot be verified with Cloudflare, the submission goes through (the local checks still apply). |

Flagged submissions are recorded in the standard log with the event `\local_slxdbotguard\event\bot_detected`
("Bot detected in a form"), including the form, the reasons (`honeypot`, `timer_missing`, `timer_invalid`,
`timer_too_fast`, `turnstile_missing`, `turnstile_failed`, `turnstile_unavailable`) and whether it was rejected. When a
submission is rejected, the form shows a generic message next to the challenge, except when only the Turnstile
challenge is missing, so as not to tell a bot which check failed.

### Turnstile keys

In the Cloudflare dashboard: *Turnstile > Add widget*, **Managed** mode, with the site's hostname. On a development site,
Cloudflare's test keys avoid registering the host:

| Site key | Secret key | Result |
|---|---|---|
| `1x00000000000000000000AA` | `1x0000000000000000000000000000000AA` | Always passes |
| `2x00000000000000000000AB` | — | The widget always blocks |
| — | `2x0000000000000000000000000000000AA` | Verification always fails |

## How it works

- **Integration points** (checked against Moodle core 4.5 to 5.3): the callbacks `extend_signup_form`,
  `validate_extend_signup_form`, `extend_forgot_password_form` and `validate_extend_forgot_password_form`.
- **Placement**: the sign-up form calls the extension before the site policy and the buttons; the forgotten password
  form, at the start of the form. The AMD module `local_slxdbotguard/turnstile` moves the challenge just before the
  submit button and then renders it (explicit rendering: moving an iframe that is already rendered would reload it).
- **Cloudflare script**: when the Turnstile keys are set, that module loads Cloudflare's official widget script,
  `https://challenges.cloudflare.com/turnstile/v0/api.js`, on the page. Cloudflare requires loading it from its own
  domain: it cannot be bundled with the plugin or pinned to a version. It is the only remote code that runs, and only on
  the protected forms (sign-up and forgotten password). A site with a Content Security Policy (CSP) must allow
  `challenges.cloudflare.com` in `script-src` and `frame-src`.
- **Token**: it is read from the request, not from the form data: if it were missing, the form would fill the field
  with its default value (a new token) and the submission would look valid. The secret used to sign it is created the
  first time (`local_slxdbotguard/secret`).

## What it does not cover

- **Login**: it does not create accounts or send emails; against brute force there is core's account lockout
  (`lockoutthreshold`).
- **Paths without a form**: `login/token.php` (mobile app and headless frontends) and sign-up through the web service
  (`auth_email_signup_user`), which does not go through `validate_extend_signup_form`.

## Privacy

It stores no personal data of its own (flagged submissions go to the standard log). It declares Cloudflare Turnstile as
an external location: the widget collects browser data, and the site sends Cloudflare the challenge response and the IP
address of the person who sends the form.

## Development

- Tests: `vendor/bin/phpunit --testsuite local_slxdbotguard_testsuite`.
- Coding style: `phpcs --standard=moodle-extra` with no warnings.
- AMD: Grunt does not build a plugin linked through a symlink (it resolves the real path, outside the Moodle tree). To
  regenerate `amd/build`, build from a real copy in `public/local/slxdbotguard` (`npx grunt amd`, with Node 22) and
  copy `amd/build` back to the repository.
