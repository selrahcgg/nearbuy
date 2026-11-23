# NearBuy — Prerequisite Questions

Two things are still pending. Everything else is built, verified and ready to demo.

## 1. Your real student number

Please give us your student number (the same format as the handout's seed row, e.g. `2023-00147`).
Only the last two digits matter; every timer and limit in the system is derived from them:

| Seed value | Formula | Lab default (D1 = 4, D2 = 7) |
|---|---|---|
| username length | `6 + D1 % 3` … `16 + D2 % 5` | 7 … 18 |
| password minimum | `8 + D2 % 4` | 11 |
| name maximum | `20 + D2` | 27 |
| lockout after 3 / 6 / 9 | `15 + D1`, `30 + 2·D1`, `60 + 4·D1` | 19 / 38 / 76 s |
| OTP lifetime | `3 + D2 % 3` | 4 minutes |
| idle timeout | `5 + D1 % 5` | 9 minutes |
| IP threshold | `8 + D2` | 15 |
| Forgot Password after | `2 + D1 % 2` | 2 |
| questions | `(D2 % 8) + 1` and successors | Q8, Q3, Q5 |

It is already in `C:\xampp\nearbuy-private\config.php` as `2023-00147`; if yours differs, change
just `seed.student_no` there and re-run `php scripts/make_seed.php` to regenerate `sql/seed.sql`
(the seeded users' numbers and the activity log can then be re-seeded).

## 2. Gmail address + App Password

We also want the OTP and alert e-mails to go out through Gmail when real credentials exist:

1. Sign in to Gmail as your lab account, enable 2-Step Verification, then create an **App Password**
   (16 characters) for mail — don't reuse your Gmail password here.
2. Paste the address and the app password into `C:\xampp\nearbuy-private\config.php` under
   `mail.username` / `mail.password` (and `mail.from_email` if you want a different reply address).
3. With `transport = 'auto'` the app will now try SMTP; if SMTP is down or blocked, it falls back
   to the local `.eml` spool, so nothing is lost.

Without this, OTPs are spooled to `C:\xampp\nearbuy-private\mail` and visible in the file system —
fine for a lab, but the app will not email real addresses by itself.

## What is already done and verified (docs/07-development-journal.md)

- All pages + scripts return HTTP 200 (and the internal folders return 404).
- Full register → OTP → login (2 steps) → profile flow passes end-to-end.
- `php scripts/monitor.php` runs and writes flags.
- 13 protections, the read-only dashboard, Chart.js, .gitignore and the docs are in place.
