# NearBuy — Audit, Testing and Submission (Appendix E)

This appendix records what was inspected, what was wrong, what was changed, what was actually
tested, and what still needs a human (instructor approval or a manual demo step).

## E.1 Audit findings

| # | Area | Finding | Severity | Action taken |
|---|---|---|---|---|
| A1 | Seed values | The old seed (D1 = 4, D2 = 7) was still in the private config, `config/config.sample.php`, `docs/01`, `02`, `04`, `07`, `08`, `09` | High | Replaced with the personal seed **D1 = 5, D2 = 6** everywhere |
| A2 | Seed fallback | `php/seed.php` silently fell back to `'47'` (another student's number) when the config value was missing or malformed | High | Fallback removed; `nb_seed()` now throws instead of substituting a foreign seed |
| A3 | Duplicated defaults | `js/main.js` carried stale numeric defaults (11 / 7 / 18 / 27) for password and username lengths | Medium | Updated to 10 / 8 / 17 / 26; PHP stays authoritative and renders the values into the form's `data-*` attributes |
| A4 | Threat model format | The table did not match Appendix B's required columns (no *Protection*, no *Expected result*) | Medium | Rewritten with **Protection · Threat · Vulnerability · Implementation · Expected result** |
| A5 | Documentation drift | `docs/06` quoted the old limits ("at least 11", "27 characters", "7", "18") | Medium | Rewritten to the exact messages the code now produces |
| A6 | Credentials in the repo | Demonstration passwords appeared in committed docs, and the generated `.docx` (which contained them) was tracked | High | Passwords removed from repo docs; `.docx` untracked (`docs/*.docx` in `.gitignore`); demo passwords **rotated**; credentials moved to the private document |
| A7 | Personal data in the repo | Personal e-mail addresses appeared in several docs | Medium | Reduced to the minimum needed for the demo; the Word file that carries them is no longer tracked |
| A8 | Stale SQL | `sql/seed.sql` and `sql/nearbuy_dump.sql` carried the old limits (lock 19/38/76, IP 15, Q8/Q3/Q5) | High | Regenerated from `nb_seed()` and import-tested into a fresh database |
| A9 | PHP / SQL correctness | No syntax errors, no raw SQL string building | — | `php -l` clean; every query is a prepared statement (verified by inspection of all non-vendor PHP) |
| A10 | Secrets | The Gmail App Password, AES key and database credentials are **not** in the repository or its history | — | Confirmed by searching the working tree and the Git history; only `config/config.sample.php` (fakes) is tracked |

## E.2 Testing performed (actual results)

| Test | Method | Result |
|---|---|---|
| PHP syntax, every non-vendor file | `php -l` | **PASS** |
| Seed parameters (23 values) equal the seed table | `nb_seed()` assertions via CLI | **PASS** (23/23) |
| Boundary validation: password 10 vs 9 characters | `nb_validate_password()` | **PASS** (10 accepted, 9 rejected with the exact message) |
| Boundary validation: username 8 vs 7 and vs 18 characters | `nb_validate_username()` | **PASS** |
| Boundary validation: name 26 vs 27 characters | `nb_validate_name()` | **PASS** |
| SQL dump import into a **fresh** database | import into `nearbuy_dump_check` | **PASS** (8 tables, 3 users, 9 answers, 55 events, 4 flags) |
| Monitoring script detects all four patterns | `php scripts/monitor.php` | **PASS** (IP over threshold HIGH, account targeted MED, OTP guessing MED, off-hours LOW) |
| Pages load, CSS/JS load | HTTP requests to localhost | **PASS** (200 for pages, `css/style.css`, `js/chart.umd.js`, `captcha_image.php` = image/png) |
| Internal folders are not reachable | HTTP requests to `php/`, `scripts/` | **PASS** (404 "Page Not Found") |
| SMTP delivery of a real e-mail | test send through the configured account | **PASS** (`transport = "smtp"`, no error) |
| Security headers on pages | inspect response headers | **PASS** (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, CSP, no-store, …) |

### Not executed automatically — run on demo day (do not claim these as machine-tested)

| Test | Why it needs a human |
|---|---|
| Live lockout timing (20 / 40 / 80 s) | Needs three real failed log-ins in sequence and a visible countdown |
| Live IP block after 14 failures | Needs 14 failures from one address within 10 minutes |
| Session idle timeout (5 minutes) | Needs a real five-minute wait |
| Alert e-mail arrival in the inbox | Needs the mail client open |
| Forgot Password → question → OTP → Change Password | Needs the e-mailed code |
| Password-history refusal (last 3) | Needs three real password changes |
| Responsive layout on a phone | Needs a device or device emulation |

## E.3 Security monitoring setup (Windows Task Scheduler)

```
schtasks /create /tn "NearBuy Monitor" /sc minute /mo 15 ^
  /tr "C:\xampp\php\php.exe C:\xampp\htdocs\nearbuy\scripts\monitor.php" /rl HIGHEST /f
```

Force a run to test it:

```
schtasks /run /tn "NearBuy Monitor"
schtasks /query /tn "NearBuy Monitor" /v /fo LIST
```

Delete it:

```
schtasks /delete /tn "NearBuy Monitor" /f
```

On a Linux host use cron instead:

```
*/15 * * * * /usr/bin/php /path/to/nearbuy/scripts/monitor.php >> /var/log/nearbuy-monitor.log 2>&1
```

The script is CLI-only (`PHP_SAPI === 'cli'`) and `scripts/` is 404-blocked by `.htaccess`, so it
cannot be triggered from a browser.

## E.4 GitHub security checklist

| Check | Status |
|---|---|
| `config.php` (real) is outside the web root and never committed | ✔ (`/nearbuy-private/` and `/config/config.php` in `.gitignore`) |
| `config/config.sample.php` committed with **fake** values only | ✔ |
| Gmail App Password absent from the working tree and history | ✔ (searched) |
| AES-256 key absent from the working tree and history | ✔ (searched) |
| Database credentials absent | ✔ |
| Private logs, mail spool and `vendor/` ignored | ✔ |
| Generated Word file (contains the demo credentials) untracked | ✔ (`docs/*.docx`) |
| Demonstration passwords rotated after being committed earlier | ✔ (fresh values are only in the private document) |

**Credential rotation / history note.** Earlier commits contain the old demonstration passwords
(the old demonstration passwords, still visible in earlier revisions) and the author's e-mail addresses.
Those passwords were **rotated**, so the leaked values no longer work. If you also want the strings
gone from history, rewrite it (this changes every commit hash — do it only before the final push):

```
git filter-repo --path docs/NearBuy-Documentation.docx --invert-paths
:: or, to scrub specific strings:
git filter-repo --replace-text replacements.txt
```

No real system credential (SMTP password, encryption key, database password) was ever committed,
so no rotation is required for those.

## E.5 Remaining items that need manual action or instructor approval

| Item | Who |
|---|---|
| Signature and approval on Appendix A (the Word file leaves the table blank) | Instructor + student |
| Confirm the real student number (last two digits must stay 56 unless the seed is regenerated) | Student |
| Run the demo checklist (lockout, IP block, idle timeout, forgot-password flow) live | Student |
| Decide whether to rewrite Git history for the old demo passwords (optional; rotation already done) | Student |
| Upload `docs/NearBuy-Documentation.docx` and paste the repository link in the private comment | Student |