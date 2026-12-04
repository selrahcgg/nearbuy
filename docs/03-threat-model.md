# NearBuy — Threat Model

Handout §12 lists thirteen protections. This document contains **one row per protection**: the
threat, the weakness it exploits, the countermeasure that was built, the CIA triad part it
defends, and how it was tested.

| # | Threat | Vulnerability it exploits | Countermeasure (built) | CIA | How I tested it |
|---|---|---|---|---|---|
| 1 | SQL injection | User input joined into SQL strings | Prepared statements (`PDO::ATTR_EMULATE_PREPARES = false`) for **every** query in `php/db.php`, `php/logger.php`, `php/users.php`, `php/otp.php`, `php/monitoring.php`, the page handlers and the scripts | C, I | Typed `' OR '1'='1` into the username on log-in and forgot password; the login was refused ("Invalid username or password") and a `LOGIN_FAILED` row was written with the literal string — the server never executed it as SQL |
| 2 | Cross-site scripting (XSS) | Reflected/stored data printed raw | `htmlspecialchars()` (`ENT_QUOTES`) through `e()` in `php/helpers.php` for every page and every dashboard value; log data is escaped on `dashboard.php`; the JS uses `textContent` only | C | Typed `<script>alert(1)</script>` into the login username and into the dashboard's username filter; the page showed escaped text and no script ran |
| 3 | CSRF | Browser allows forms to be sent cross-site | A 32-byte random `csrf_token` in every POST form, verified on the server in `nb_require_csrf()`; requests without it get HTTP 400 and a `CSRF_REJECTED` log | A, C | Removed the token with browser tools → the form was rejected (400); same for the logout form |
| 4 | Username enumeration | "Invalid username" vs "Invalid password" differ, revealing accounts | Identical messages for a wrong username and a wrong password in `login.php` and `forgot_password.php` | C | Compared the two messages side by side — byte-identical |
| 5 | IP blocking | A single IP guessing many accounts succeeds | 10-minute failure window; at the seeded threshold of 15 failures from one IP, `ip_blocks` blocks it for 10 minutes and logs `IP_BLOCKED` | C | Seeded log contains 16 `LOGIN_FAILED` rows from `203.0.113.45`; `php scripts/monitor.php` wrote the `IP_OVER_THRESHOLD` flag; direct DB check confirmed the row |
| 6 | Session hijacking / abuse | Sessions persist; browsers are stealable | `session_regenerate_id(true)` at log-in; HttpOnly + SameSite=Lax + Secure (when HTTPS) cookies; seeded idle timeout enforced server-side on every request; log-out destroys the session | A, C | Idle the session, then reload — the server logged `SESSION_TIMEOUT` and the session is gone; log-out revokes immediately |
| 7 | Reuse of old passwords | Users reuse passwords | `password_history` keeps the hashes of the last 3 passwords; change refused with "You cannot reuse a recent password." | C | Tried to change to the current password → refused |
| 8 | Bot form spam | Bots post forms without seeing them | Honeypot field `website` in the registration form: filled → the form is silently rejected and a `HONEYPOT_TRIGGERED` event is logged. Not shown, not validated anywhere else | A | Filled the hidden field and submitted → no account was created, the event was in the log |
| 9 | Evidence loss / tampering | The log is editable | `activity_log` is append-only: triggers `activity_log_no_update` / `activity_log_no_delete` reject UPDATE/DELETE at the database level; the application never issues them | A, I | `UPDATE activity_log SET ...` from the DB returns the SQLSTATE `45000` error; the app never runs UPDATE/DELETE on that table |
| 10 | Information disclosure | Errors, PHP notices, or wrong values leak internals | Users never see PHP or SQL errors: the exception handler writes to the private log; forms show friendly messages; `errors.php`-style page shows only a code + text | A, C | Submitted a malformed OTP and a non-existent username: only friendly messages |
| 11 | Secrets in the code | Credentials in files that are committed or served | Config secrets live in `C:\xampp\nearbuy-private\config.php` (outside the web root) and `config/config.sample.php` holds only fakes; `.htaccess` returns 404 for `config/`; Git history was checked | C, I | `git log -S` searched for real secrets; none |
| 12 | Defacement / caching attacks | Files served, stale content | `Options -Indexes`; `.htaccess` + `404.php`; security headers (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, …) on every page | A, C | Opening `/nearbuy/php/` and `/nearbuy/scripts/monitor.php` returns "Page Not Found" |
| 13 | Data readable at rest by attackers | Database contents are plain text | Passwords, answers and OTPs are one-way hashes; the TIN is encrypted with **AES-256-CBC** (`openssl_encrypt` + random IV, `php/crypto.php`) and decrypted only on `profile.php` for the owner | C, I | `SELECT` from `users` shows the TIN base64-ciphertext; `profile.php` for the owner shows the plain TIN |

### Extra testing of the seeded attack data

The seeded log contains planted attacks (from the `203.0.113.45` range and two other IPs): the
`monitor` script writes `IP_OVER_THRESHOLD` (`203.0.113.45`, 16 failures), `ACCOUNT_TARGETED`
(`jdelacruz`, 4 IPs), `OTP_GUESSING` (`mreyes`, 5 wrong OTPs in 10 minutes) and
`OFF_HOURS_LOGIN` (`jdelacruz` at 02:30 A). All of them appear on the dashboard under "Flags" and in `php scripts/monitor.php`'s console
summary. The dashboard also shows the freshly generated flags after running the script.

### Verification of the read-only dashboard

`dashboard.php` renders, `dashboard_data.php` returns 403 when there is no admin session, and
`php scripts/monitor.php` detects the four patterns. The auto-refresh stops counting as activity
(`NB_NO_ACTIVITY_UPDATE`), so the idle timeout still fires while an admin sits quietly — and the
next poll answers 403, where `dashboard.js` redirects to `login.php?timeout=1`.
