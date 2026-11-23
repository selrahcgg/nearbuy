# NearBuy — System Proposal (IT 107 · Secure Registration, Authentication and Monitoring)

## Project purpose

A small, secure web system where people:

1. **Create an account** with their real personal data (identity, address, and their NearBuy
   profile fields),
2. **Verify the account** by entering a 6-digit code sent to their e-mail,
3. **Log in** with a username and password and a second 6-digit code sent by e-mail,
4. **Recover a password** through three seeded security questions and another e-mailed code,
5. **Read** a read-only, admin-only monitoring dashboard that shows everything that happened,
6. And let the **security team** run the monitoring script (`php scripts/monitor.php`) to flag
   attack patterns.

Everything is PHP + MySQL under XAMPP. The system's authority model follows the hierarchy in the
policy document: our own student number from the seeded config, our product config, the user.

## Handout-required pieces (map to "15. Project structure")

| Item | Where it lives |
|---|---|
| All PHP | `php/` + the page files in the web root |
| All stylesheets | `css/style.css` |
| All JavaScript (incl. Chart.js) | `js/` — `js/chart.umd.js` is the locally vendored copy, no CDN |
| Database, sessions, email, dashboard data | `php/` |
| The monitoring script | `scripts/monitor.php` |
| Secrets (config.php) | `C:\xampp\nearbuy-private\` — outside the web root |
| Committed config template | `config/config.sample.php` |
| `.gitignore` | Lists `config/config.php`, `vendor/` and the error log |
| No inline styles / no inline scripts | Enforced by `css/` and `js/` only |
| Directory listing off, `.php` opening in a browser = "Page Not Found" | `.htaccess` + `404.php` |

## Registration

- Core fields: ID Number (`xxxx-xxxx`), First/Middle/Family Name (with optional name extension),
  Birthdate (age ≥ 18, server-checked), six address fields, Email, Username, Password,
  Re-enter Password.
- NearBuy system fields (at least 4 of at least 3 kinds): Account Type, Mobile Number, Business
  Name, Business Category, TIN. (We ship five system fields: `account_type`, `mobile_number`,
  `business_name`, `business_category`, `tin`.)
- Three seeded security questions with answers stored as hashes of the lowercased answers.
- Privacy consent via a required checkbox with the given text, stored with `consent_at`.
- A honeypot field (`website`) that refuses the form silently when filled.
- CAPTCHA on the registration form, verified on the server, one attempt per image.
- Server-side validation of every field with the exact handout messages
  (see `docs/06-error-message-mapping.md`).
- Uniqueness checks for ID Number, e-mail and username; the registration handler repeats them, so
  the form works even with JavaScript off.

## Authentication

- Login: username + password, CAPTCHA, then **two-step** — the session is only created after the
  e-mailed log-in code is accepted.
- Seeded progressive lockout: 3 / 6 / 9 failed attempts → 19 / 38 / 76 seconds here, with
  alert e-mails at each new tier.
- IP blocking: 15 failures from one IP within the 10-minute window block the IP for 10 minutes.
- CAPTCHA on login is logged (`CAPTCHA_FAILED`) but does not count toward lockout.
- "Forgot Password?" appears after 2 failures; wrong answers count toward the same lockout.

## Password recovery

1. Identify your account (username, CAPTCHA, identical message for unknown users).
2. Answer one of your three seeded security questions.
3. Enter the 6-digit reset code sent to your e-mail.
4. Only then can you open Change Password; it refuses Weak passwords and the last 3 passwords.
   The reset link cannot be replayed, and it expires after the seeded 4 minutes.

## Monitoring dashboard

Read-only, admin-only, with summary cards, the last 24 hours of failed log-ins per hour (Chart.js
bar chart), the five top IPs, the security flags, and the latest 50 events with date/event-type/
username/IP filters. Every value is escaped; nothing is interactive. Auto-refresh every 60 seconds
via `dashboard_data.php` (which does not extend the session).

## Monitoring script

`php scripts/monitor.php` — CLI only, blocked from the browser. Reads the last 24 hours and flags
four patterns into `security_flags`:

| Pattern | Rule | Severity |
|---|---|---|
| IP over threshold | One IP with ≥ 15 failures | HIGH |
| Account targeted | One username with failures from 3+ IPs | MED |
| OTP guessing | 5+ wrong OTPs in a 10-minute window for one account | MED |
| Off-hours log-in | A successful log-in between 12:00 AM and 5:00 AM PHT | LOW |

See `docs/07-development-journal.md` for what was done and `docs/08-test-accounts.md` for the demo
credentials.

## What is still pending

- Your real student number (`seed.student_no` in the real config, currently the lab default
  `2023-00147`).
- The Gmail address and App Password for OTP e-mails (the real config points at `your.address`;
  while empty, mail is spooled to `C:\xampp\nearbuy-private\mail`).

See `docs/09-prerequisite-questions.md` — asking before these are supplied is deliberate: the
build, the demo and everything else on this page is complete without them.
