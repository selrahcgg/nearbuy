# NearBuy — Test Accounts

Exactly **one administrator and two member accounts**, all verified, with known passwords and
inboxes that can be opened on demo day.

| Username | Password | Role | ID Number | E-mail (inbox you can open) |
|---|---|---|---|---|
| `admin` | `Admin@NearBuy2026` | Administrator | `2023-0001` | `charlsowen.aradillos@csucc.edu.ph` |
| `jdelacruz` | `Juan@NearBuy2026` | Member | `2023-0147` | `owenaradillos30@gmail.com` |
| `mreyes` | `Maria@NearBuy2026` | Member | `2023-0148` | `owenaradillos30+nearbuy@gmail.com` |

`owenaradillos30+nearbuy@gmail.com` is Gmail plus-addressing: the message still arrives in the same
`owenaradillos30@gmail.com` inbox, which lets two demo accounts have two distinct addresses without
a second mailbox.

## How to log in on demo day

1. Open `http://localhost/nearbuy/login.php`.
2. Enter the username, the password above and the CAPTCHA image.
3. A 6-digit code is sent to that account's e-mail inbox (SMTP, from
   `charlsowen.aradillos@csucc.edu.ph`). Enter it on the OTP page.
4. The administrator lands on the monitoring dashboard; members land on their profile.

The code is stored hashed, expires after the seeded 4 minutes, allows three wrong entries and is
single-use. It cannot be skipped.

## Security-question answers (Forgot Password)

With the seed `2023-00147` the questions are **Q8, Q3, Q5** (see `docs/02-seed-table.md`).
Answers are case-insensitive; they are stored as hashes.

| Username | Q8 | Q3 | Q5 |
|---|---|---|---|
| `admin` | adobo | admin teacher | admin street |
| `jdelacruz` | adobo | mrs reyes | mabini street |
| `mreyes` | sinigang | mr santos | rizal street |

## Mail transport

`transport = 'auto'`: SMTP when the App Password is configured (as it is now), otherwise the local
spool at `C:\xampp\nearbuy-private\mail\` — every message is also written there as a `.eml` if SMTP
fails, so nothing is lost.

## Database

The three accounts are created by `sql/seed.sql` (or `scripts/make_seed.php`). The full submission
dump is `sql/nearbuy_dump.sql`; it contains all tables — `users`, `auth_answers`, `otps`,
`otp_sends`, `password_history`, `ip_blocks`, `activity_log`, `security_flags` — with the seeded
test records (3 users, 9 answers, 55 log events, 4 flags, 1 blocked IP).

To rebuild the live database from the seed:

```bat
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\nearbuy\sql\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\nearbuy\sql\seed.sql
C:\xampp\php\php.exe C:\xampp\htdocs\nearbuy\scripts\monitor.php
```

To change the admin password from the command line:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\nearbuy\scripts\create_admin.php --reset --password=NewStrongPassword1!
```