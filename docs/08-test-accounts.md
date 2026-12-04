# NearBuy — Test Accounts

One administrator and two member accounts, all verified, with the personal seed D1 = 5, D2 = 6.
The **passwords and the inboxes are deliberately not in this public repository**: they are held in
the private submission document `NearBuy-Test-Accounts-and-Credentials` (kept outside the repo)
and in the submitted Word file.

| Username | Role | ID Number | Inbox |
|---|---|---|---|
| `admin` | Administrator | `2023-0001` | the school address configured for the administrator (see the private document) |
| `jdelacruz` | Member | `2023-0147` | the demo Gmail inbox (member 1) |
| `mreyes` | Member | `2023-0148` | the same demo Gmail inbox via plus-addressing (member 2) |

Each account has a known demonstration password (private document) that satisfies the seeded
minimum of **10 characters** with at least two character classes.

## How to log in on demo day

1. Open `http://localhost/nearbuy/login.php`.
2. Enter the username, the password and the CAPTCHA image.
3. A 6-digit code is e-mailed to that account's inbox (SMTP; the spool at
   `C:\xampp\nearbuy-private\mail\` is the fallback). Enter it on the OTP page.
4. The administrator lands on the monitoring dashboard; members land on their profile.

The code is hashed, expires after the seeded **3 minutes**, allows three wrong entries, is
single-use and cannot be skipped.

## Security-question answers (Forgot Password)

With D2 = 6 the seeded questions are **Q7, Q2, Q4** (see `docs/02-seed-table.md`). Answers are
case-insensitive and stored as hashes.

| Username | Q7 | Q2 | Q4 |
|---|---|---|---|
| `admin` | adobo | admin teacher | admin street |
| `jdelacruz` | adobo | mrs reyes | mabini street |
| `mreyes` | sinigang | mr santos | rizal street |

## Mail transport

`transport = 'auto'`: SMTP when the App Password is configured, otherwise the local spool. Every
message that cannot go out by SMTP is written to `C:\xampp\nearbuy-private\mail\` as a `.eml`, so
nothing is lost during a demo.

## Database

The three accounts are created by `sql/seed.sql` (or `scripts/make_seed.php`). The submission dump
`sql/nearbuy_dump.sql` contains all tables — `users`, `auth_answers`, `otps`, `otp_sends`,
`password_history`, `ip_blocks`, `activity_log`, `security_flags` — with the seeded records
(3 users, 9 answers, 55 log events, 4 flags, 1 blocked IP).

Rebuild the live database:

```bat
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\nearbuy\sql\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\nearbuy\sql\seed.sql
C:\xampp\php\php.exe C:\xampp\htdocs\nearbuy\scripts\monitor.php
```

Change the administrator password from the command line:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\nearbuy\scripts\create_admin.php --reset --password=YourNewStrongPassword1!
```
