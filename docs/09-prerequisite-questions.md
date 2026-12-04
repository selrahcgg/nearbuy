# NearBuy — Prerequisite Questions

## Already configured

- **Gmail SMTP**: the App Password is configured in `C:\xampp\nearbuy-private\config.php` and a
  real test e-mail was delivered (`transport = "smtp"`, no error). Every OTP and alert goes to the
  account's registered inbox; the spool at `C:\xampp\nearbuy-private\mail\` remains the safety net.
- **Test accounts**: one administrator and two members — `admin`, `jdelacruz`, `mreyes` — with
  known passwords and readable inboxes (see `docs/08-test-accounts.md`).
- **SQL dump**: `sql/nearbuy_dump.sql` (all tables, seeded records).

## Still to confirm

**Your real student number** for `seed.student_no`. The build, the seed table, the SQL dump and
the documentation all use the lab default **`2023-00147`** (D1 = 4, D2 = 7 → username 7–18,
password 11, names 27, lockout 19/38/76 s, OTP 4 min, idle 9 min, IP threshold 15, questions
Q8/Q3/Q5).

If your real number differs:

1. Change only `seed.student_no` in `C:\xampp\nearbuy-private\config.php`.
2. Run `php scripts/make_seed.php` to regenerate `sql/seed.sql`.
3. Reload the database:
   `mysql -u root < sql/schema.sql` then `mysql -u root < sql/seed.sql`.
4. Run `php scripts/monitor.php` and regenerate `sql/nearbuy_dump.sql`.
5. Regenerate `docs/NearBuy-Documentation.docx`.

## Final demo checklist (handout section 18)

- Open the database: no readable password, answer, OTP or encrypted field.
- JavaScript off → the server still rejects bad input.
- Fail log-in 3 times → locked; reload, clear cookies, re-enable the button → still refused.
- Alert e-mail arrives with time, IP and browser.
- OTP step: typing the profile URL directly sends you back.
- Change Password URL directly → "Access denied".
- Wrong OTP 3 times, then the right one → the right one fails (cancelled).
- `php scripts/monitor.php` detects the four patterns and writes flags.
- The dashboard shows every element in handout section 13.2.