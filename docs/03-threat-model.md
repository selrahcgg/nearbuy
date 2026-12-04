# NearBuy — Threat Model (Appendix B)

One row per protection required by the handbook (§12). **Protection · Threat · Vulnerability ·
Implementation · Expected result**. CIA column retained: C = confidentiality, I = integrity,
A = availability.

| # | Protection | Threat | Vulnerability | Implementation | Expected result | CIA |
|---|---|---|---|---|---|---|
| 1 | SQL injection | Attacker injects SQL | User input joined into SQL strings | PDO with `ATTR_EMULATE_PREPARES = false`; every query in `php/db.php`, `php/logger.php`, `php/users.php`, `php/otp.php`, `php/monitoring.php`, the pages and the scripts is a prepared statement | `' OR '1'='1` is stored/compared as text; no query is altered; the attempt appears in the log | C, I |
| 2 | Cross-site scripting (XSS) | Attacker stores/reflects script | Untrusted value printed raw | `htmlspecialchars()` via `e()` for every rendered value, including dashboard log data; `js/dashboard.js` uses `textContent`/`createElement` only | `<script>alert(1)</script>` is displayed as text and never executes | C, I |
| 3 | CSRF | Cross-site form post | Browser sends cookies cross-site automatically | 32-byte `csrf_token` in every POST form; `nb_require_csrf()` validates it server-side; failures get HTTP 400 and a `CSRF_REJECTED` log | Removing the token with browser tools refuses the request | A, C |
| 4 | Username enumeration | Attacker learns which accounts exist | Different messages for unknown user vs wrong password | Identical messages in `login.php` and `forgot_password.php`; forgot-password proceeds to the same question screen for unknown users | Wrong username and wrong password are indistinguishable | C |
| 5 | IP blocking | One host guesses many accounts | No per-host limit | `ip_blocks` + the 10-minute failure window; at the seeded **14** failures from one IP the address is blocked 10 minutes and `IP_BLOCKED` is logged | Seed data (16 failures from `203.0.113.45`) is blocked and flagged | A, C |
| 6 | Session hardening | Session theft/replay | Long-lived, readable sessions | `session_regenerate_id(true)` at log-in; HttpOnly + SameSite=Lax (+Secure on HTTPS) cookies; seeded **5-minute** idle timeout enforced server-side; log-out destroys the session | Old session ID is unusable; idle sessions expire even with the back button | A, C |
| 7 | Password history | Reusing an old password | Nothing remembers previous hashes | `password_history` stores hashes of the last 3 passwords; reuse refused with "You cannot reuse a recent password." | Changing back to a recent password fails | C |
| 8 | Honeypot | Bot form spam | Bots submit every field | Hidden `website` field in the registration form; if filled, the submission is silently refused and `HONEYPOT_TRIGGERED` is logged | Bots create no accounts; humans are unaffected | A |
| 9 | Activity log | Evidence tampering/loss | Log rows can be edited | Append-only `activity_log`; triggers `activity_log_no_update` / `activity_log_no_delete` reject UPDATE/DELETE (SQLSTATE 45000); the application never issues them | Log cannot be altered or erased, even from the database | A, I |
| 10 | Error handling | Information disclosure via errors | PHP/SQL errors shown to users | Exception/shutdown handlers write to the private log; users get a friendly page; validation messages only | No SQL, path or credential detail reaches the browser | A, C |
| 11 | Secrets management | Credentials leak | Secrets in committed/served files | Real config outside the web root (`.gitignore`); `config/config.sample.php` has fakes; `.htaccess` 404s `config/`; history searched for the AES key and App Password | Nothing secret is committed or served | C, I |
| 12 | Security headers | Clickjacking, MIME sniffing, caching of protected pages | Missing response headers | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, CSP, `X-XSS-Protection: 0`, `Cache-Control: no-store`, `Pragma`, `Expires` on every page | Headers verified in the network tab | A, C |
| 13 | Encryption at rest | Database readable by an intruder | Sensitive field stored in clear text | TIN encrypted with AES-256-CBC (`openssl_encrypt`, random IV, key outside the web root); passwords/answers/OTPs are one-way hashes | `tin_encrypted` is unreadable ciphertext; only the owner sees the plain value on `profile.php` | C, I |

## Seeded attack data (all four monitor patterns fire)

`scripts/make_seed.php` plants a realistic attack history: 16 failed log-ins for `203.0.113.45`
across 8 usernames, `jdelacruz` attacked from 4 different IPs, 5 wrong OTPs for `mreyes` inside
10 minutes, and an off-hours successful log-in (`jdelacruz`, 02:30). Running
`php scripts/monitor.php` writes the four flags:

| Pattern | Severity | Target |
|---|---|---|
| `IP_OVER_THRESHOLD` | HIGH | `203.0.113.45` (16 failures ≥ 14) |
| `ACCOUNT_TARGETED` | MED | `jdelacruz` (4 IPs) |
| `OTP_GUESSING` | MED | `mreyes` (5 in 10 min) |
| `OFF_HOURS_LOGIN` | LOW | `jdelacruz` (02:30) |

## Read-only dashboard verification

`dashboard_data.php` answers **403** without an admin session; the auto-refresh defines
`NB_NO_ACTIVITY_UPDATE` so polling does not reset the idle timer, and on 403 `js/dashboard.js`
redirects to `login.php?timeout=1`. Escaping of attacker-controlled log data is covered by row 2.
