# NearBuy — Test Accounts

Seeded accounts (verified, usable for the demo). Passwords are the lab defaults from
`sql/seed.sql`; "strength" is Medium or Strong.

| Username | Password | Role | ID Number | Notes |
|---|---|---|---|---|
| `admin` | `Admin@NearBuy2026` | Administrator | `2023-0001` | Created by `sql/seed.sql`, made via `scripts/create_admin.php` for the seed |
| `jdelacruz` | `Juan@NearBuy2026` | Member | `2023-0147` | Locked out in the seeded log (tier 1) |
| `mreyes` | `Maria@NearBuy2026` | Member | `2023-0148` | Owner; the seeded OTP-guessing target |
| `pgarcia` | `Pedro@NearBuy2026` | Member | `2023-0149` | The seeded off-hours log-in |
| `lsantos` | `Liza@NearBuy2026` | Member | `2023-0150` | Owner |

Login flow for a member: log in at `login.php`, then enter the 6-digit code that arrives at the
account's e-mail address. The code is sent to the addresses stored in the database:

| Username | Registered e-mail |
|---|---|
| `admin` | `admin@nearbuy.test` |
| `jdelacruz` | `juan.delacruz@example.com` |
| `mreyes` | `maria.reyes@example.com` |
| `pgarcia` | `pedro.garcia@example.com` |
| `lsantos` | `liza.santos@example.com` |

## Answers (for the seeded security questions)

Questions come from `php/seed.php` (`nb_auth_question_bank()`); with `2023-00147` they are
**Q8, Q3, Q5** (per `docs/02-seed-table.md`). The seeded answers (lowercased) are:

| Username | Q8 | Q3 | Q5 |
|---|---|---|---|
| `admin` | adobo | admin teacher | admin street |
| `jdelacruz` | adobo | mrs reyes | mabini street |
| `mreyes` | sinigang | mr santos | rizal street |
| `pgarcia` | pancit | mrs cruz | sampaguita street |
| `lsantos` | tinola | mrs lim | acacia street |

Case-insensitive answers; answers are stored as hashes.

## E-mail transport while real credentials are missing

With the current `config.php` (placeholder Gmail address/App Password), the transport is `auto`
→ SMTP is unavailable, so everything is written as `.eml` files to
`C:\xampp\nearbuy-private\mail`. Open those files in a mail client to read the OTPs (the lab
defaults above only work because `sql/seed.sql` hashed the same defaults the demo uses).

## Smoke-test account

The end-to-end smoke test (see `docs/07-development-journal.md`) used account `e2euser01`
(e-mail `e2e@nearbuy.test`) and its data was removed afterwards, so the database shows only the
seed above.
