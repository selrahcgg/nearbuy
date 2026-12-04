# NearBuy — Design Decisions

Every "Your call" from the handout is listed here with the decision that was made, why it was made,
and where the code implements it. This is the second of the two written argument documents
(the other is `docs/03-threat-model.md`).

## 1. Protecting the activity log itself (handout 13.3)

> Should the database account your app uses be allowed to delete rows from the log table at all?

**Decision:** the application never issues UPDATE or DELETE against `activity_log` — not the
handler code, not the scripts. Instead, the triggers `activity_log_no_update` and
`activity_log_no_delete` (in `sql/schema.sql`) make *any* attempt to update or delete a row fail
with SQLSTATE `45000` ("activity_log is append-only"). The application therefore does not need a
policy exception; it works with the stricter account.

**Why:** the whole value of the log is that it cannot be edited or erased by an attacker who
reaches the database, and cannot be cleaned up when evidence is disposed of.

## 2. Scheduling the monitoring script (handout 14.2)

> Explain how you would schedule the script to run every 15 minutes.

**Decision:** a Windows Task Scheduler task:

```bat
schtasks /create /tn "NearBuy Monitor" /sc minute /mo 15 /tr "C:\xampp\php\php.exe C:\xampp\htdocs\nearbuy\scripts\monitor.php"
```

or, where the box has it, cron:

```cron
*/15 * * * * /usr/bin/php /usr/local/xampp/htdocs/nearbuy/scripts/monitor.php >> /var/log/nearbuy-monitor.log 2>&1
```

The script is idempotent (the `security_flags` table's unique key is pattern + target + day), so
running it more often or being interrupted mid-run is safe; nothing is duplicated. `php -l`
passes on every file, and the script is only reachable from the CLI (`PHP_SAPI === 'cli'` check plus
`.htaccess` 404 for `scripts/`).

## 3. Password strength (handout: "Weak is not accepted; Medium and Strong are accepted")

**Decision:** `nb_password_score()` (in `php/validation.php`): **Weak** when fewer than 2 character
classes are present, or length < `password_min`. **Strong** when length ≥ `password_min + 4` **and**
at least 3 classes. Everything else is **Medium**, which is accepted. On registration and on
Change Password, Weak is refused with:

```
Your password is too weak. Use at least 10 characters with upper case, lower case, numbers or symbols.
```

The strength meter is *client-side advice only*: the server is the authority, and the login page's
password field is disabled while locked.

## 4. A wrong CAPTCHA does not count toward lockout (handout: your call, item 13.3's successor)

**Decision:** `nb_captcha_verify()` returns true/false; it is checked *after* CSRF and after the
lockout/IP check in `login.php` and `forgot_password.php`, and only when it fails do we show
`The CAPTCHA code is incorrect. Please try the new code.` — and log `CAPTCHA_FAILED`. It does
**not** increment `failed_logins` and does **not** call `nb_note_login_failure()`, so it cannot
lock an account. Every attempt (success or failure) deletes the old answer: `nb_captcha_verify`
always `unset($_SESSION['captcha'])`, so a stored answer can be used at most once, and each new
image creates a new one. The client script (`js/main.js`) clears the CAPTCHA on refresh.

**Why:** CAPTCHA is an anti-script measure, not an anti-account-abuse measure. If a bad CAPTCHA
counted, a bot retrying CAPTCHAs could burn someone's lockouts; if it is logged and used for
threshold monitoring, it still is evidence without enforcing anything. The design gives what is
wanted: bots are delayed, humans are never penalised, and the event is still visible to the admin.

## 5. Name Extension, including the "Other" form with Roman numerals

`nb_validate_extension_choice()` accepts `''`, `Jr.`, `Sr.`, `Other`. When `Other` is chosen, the
text field is validated by `nb_validate_extension_other()`: it must be non-empty, digits are
forbidden, and the text must match `^[IVX]+\.?$` — Roman numerals such as `I, II, III, IV, IX, X`.
On save the value is uppercased (`mb_strtoupper`) and stored as the `name_extension` string.
The user-facing dropdown uses "Other" because `Jr.` and `Sr.` both contain a period; the extension
is the *value*, so nothing is broken by the punctuation.

## 6. User input that contains digits: mobile and TIN

The browser formats the mobile number as `0917-123-4567` and the TIN as `000-000-000-000`; both are
consistent with the server rules, and the server normalises anyway:

- `nb_validate_mobile()` strips non-digits before the `^09\d{9}$` check (accepts `09171234567` and
  `0917-123-4567`).
- `nb_validate_tin()` strips non-digits and accepts 12 or 14 digits.
- `nb_format_mobile()` / `nb_format_tin()` write the canonical dashes at rest.

## 7. Where login lockout lives and where IP blocking lives

- **Per-account lockout** is stored in `users` (`failed_logins`, `lockout_tier`, `locked_until`)
  and enforced in `nb_note_login_failure()`. Wrong passwords and wrong reset answers both count.
- **Per-IP blocking** is stored in `ip_blocks` and derived from `LOGIN_FAILED` events inside the
  10-minute window. The two are independent by design: an attacker can brute-force from a dynamic
  source address (per-account lockout wins) or spin accounts from one host (IP block wins).

## 8. Alert emails

Alerts are e-mails, sent through the same transport as everything else (Gmail SMTP when real
credentials are configured, otherwise the local `.eml` spool in `C:\xampp\nearbuy-private\mail`):

- Lockout tier 1 / 2 / 3: `nb_send_lockout_alert()` — time, IP, browser, link to Forgot Password.
- Password changed: `nb_send_password_changed_alert()` — time, IP, browser, link to Forgot Password.

Both record `ALERT_EMAIL_SENT` (or `ALERT_EMAIL_FAILED`) in the activity log. With the spool
transport, the `.eml` files are still in `C:\xampp\nearbuy-private\mail` so the demo can show them.

## 9. Two-step login is mandatory and un-disableable

A session exists only after the e-mailed code is verified in `verify_otp.php`. There is no
"trust this device" or "skip OTP" option anywhere in the code. The OTP is single-use, hashed,
expires after 4 minutes and allows three wrong entries before the code is cancelled.

## 10. Dashboard scope and refresh

- The dashboard shows: 7 summary cards (successful log-ins, failed log-ins, accounts locked now,
  IPs blocked now, OTPs sent, OTP failures, alert e-mails sent — all today), the last 24 hours of
  failed log-ins per hour (Chart.js bar chart), the top 5 IPs with their blocked status, the
  `security_flags` findings, and the latest 50 events with date/event-type/username/IP filters.
- Auto-refresh is 60 seconds and reads `dashboard_data.php`, which defines `NB_NO_ACTIVITY_UPDATE`
  so the poll does not reset the idle timer (§14 of `php/security.php`).
- Everything shown is escaped, and the browser side only uses `textContent` / `createElement` —
  never `innerHTML` — because usernames and details come from attackers.

## 11. Where the login-page lockout UI comes from

When the server locks the account or IP, `login.php` disables the inputs and the buttons
(`data-lock-disable`) and shows a `lock-notice` with a server-authoritative countdown
(`data-lock-countdown`). `js/main.js` re-enables nothing: the countdown just reaches zero and the
page reloads, and the server still refuses until the lock expires. The "Forgot Password?" link
appears after 2 failures; `forgot_password.php` propagates the IP-block state too.

## 12. Transport choice for e-mail

`transport = 'auto'` (config): SMTP when a real username/password are set, otherwise the local
`.eml` spool. A fallback: if SMTP throws, the message is written to the spool rather than lost.

## 13. Where secrets are committed

`config/config.sample.php` is the committed copy — every value is a placeholder or a fake
(`CHANGE_ME_32_RANDOM_BYTES_BASE64` for the AES key). The real config is outside the web root.
`git log -S` was searched during the build for the AES key, SMTP password and any real address;
none of them ever appear in history.

## 14. The student number that the seed uses

The handout asks us to change only `seed.student_no`; every timer/limit follows. We use the
personal seed **D1 = 5, D2 = 6** (the student number ending in 56), kept only in the private
config. `nb_seed()` throws if it is missing or malformed — it never falls back to another student's
number. See `docs/09-prerequisite-questions.md`.

## 15. Demonstration account credentials

Seeded, verified accounts (one administrator, two members):

- `admin` — administrator
- `jdelacruz` — member
- `mreyes` — member

The demonstration passwords and inboxes are deliberately kept out of this public repository; they
live in the private test-accounts document submitted with the project and are summarized (roles,
ID numbers and security questions) in `docs/08-test-accounts.md`.

Password strength is "Medium" or "Strong"; the security questions have the seed answers in
`docs/02-seed-table.md` / `sql/seed.sql`.
