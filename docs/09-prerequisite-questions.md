# NearBuy — Prerequisite Questions

## Configured

- **Personal seed**: D1 = 5, D2 = 6 (student number ending in 56). Only the last two digits matter;
  the full number lives only in `C:\xampp\nearbuy-private\config.php`.
- **Gmail SMTP**: the App Password is configured in the private config; a real test e-mail was
  delivered (`transport = "smtp"`). The spool at `C:\xampp\nearbuy-private\mail\` remains the
  fallback.
- **Test accounts**: `admin`, `jdelacruz`, `mreyes` — roles and inboxes in
  `docs/08-test-accounts.md`; passwords in the private credentials document.
- **SQL dump**: `sql/nearbuy_dump.sql` (all tables, seeded records; import-tested).

## Still to confirm (manual action)

**The full student number.** The build uses a placeholder ending in **56**
(`2023-00156`). If your real number differs in its leading digits, that changes nothing (only the
last two digits matter), but you may want the real number in the private config for the record.
If the last two digits are not 56, everything below must be regenerated:

1. Set `seed.student_no` in `C:\xampp\nearbuy-private\config.php` (private config only).
2. `php scripts/make_seed.php` → regenerates `sql/seed.sql`.
3. Reload: `mysql -u root < sql/schema.sql` then `mysql -u root < sql/seed.sql`.
4. `php scripts/monitor.php`, then regenerate `sql/nearbuy_dump.sql`.
5. Regenerate `docs/NearBuy-Documentation.docx`.

## Final demo checklist (handbook §18)

- Open the database: no readable password, answer, OTP or encrypted field.
- JavaScript off → the server still rejects bad input.
- Fail log-in 3 times → locked for 20 s; reload, clear cookies, re-enable the button → still refused.
- Alert e-mail arrives with time, IP and browser.
- OTP step: typing the profile URL directly sends you back.
- Change Password URL directly → "Access denied".
- Wrong OTP 3 times, then the right one → the right one fails (cancelled).
- Forgotten password after **3** failures → Forgot Password link appears.
- `php scripts/monitor.php` detects the four patterns and writes flags.
- The dashboard shows every element in handbook §13.2.