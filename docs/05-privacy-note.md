# Privacy Note

> Based on the Data Privacy Act of 2012 (Republic Act No. 10173) — personal data is processed on
> consent, kept minimal, encrypted at rest, and only for as long as the system needs it.

**Responsible party:** NearBuy (the laboratory system for IT 107, Information Assurance and Security
1, Caraga State University). The deployment is at `C:\xampp\htdocs\nearbuy`.

## What we collect and why

| Data | Why it is needed | How it is stored |
|---|---|---|
| ID Number, first/middle/family name + extension, birthdate, six address fields, e-mail, mobile number | Identity, delivery of OTPs and security alerts, recovery of the account | Plain text (identifier and contact data are not sensitive per RA 10173) |
| Username, password hash | Account authentication | Username plain; password stored as a one-way hash (`password_hash`) |
| Three security answers | Account recovery when the password is lost | Hashed after lowercasing (`password_hash`) |
| NearBuy system fields: account type, mobile number, business name, business category, TIN | Profile fields | TIN encrypted with AES-256-CBC at rest (`tin_encrypted`) |
| IP address, user agent, event type, details, timestamps | Detect attacks, lockouts, and run the monitoring dashboard | `activity_log` (append-only) |
| Consent date/time, password-change history, lock counters | Legal basis + security audit trail | `users.consent_at`, `password_history` |

We collect only the fields the system actually uses. The registration form marks every field as
required or `optional` (all new NearBuy system fields except Account Type are optional).

## Consent

The registration form has a required, unchecked-by-default checkbox: *"I have read the Privacy
Notice and agree to the collection and processing of my personal data in accordance with the
Data Privacy Act of 2012 (RA 10173)."* Registration is refused if it is not ticked; `consent_at`
records the exact time.

## How data is protected (from `php/security.php`, `php/crypto.php`, `php/db.php`)

- Passwords, answers and OTPs are stored with one-way hashes and are never recoverable.
- The TIN is encrypted with AES-256-CBC using a random 16-byte IV and the key kept in
  `C:\xampp\nearbuy-private\config.php`; decrypted only by `profile.php`, for the owner.
- Every database query uses a prepared statement (`PDO::ATTR_EMULATE_PREPARES = false`); every
  page shows values through `htmlspecialchars()`.
- Forms use CSRF tokens; all validation is server-side.
- Accounts lock after failed attempts; abusive IP addresses are blocked in 10 minutes.
- Sessions regenerate their ID at log-in; cookies are HttpOnly, SameSite=Lax, secure when HTTPS;
  the session expires after 9 idle minutes (seeded) and log-out destroys the session.
- Security events go to the append-only `activity_log`; the database triggers refuse UPDATE and
  DELETE on that table.
- Error details go to the log file in the private directory; users never see PHP or SQL errors.
- Secrets (DB, SMTP, CAPTCHA, encryption key) live outside the web root and are in `.gitignore`.

## How long we keep it

Active accounts keep their profile while the account exists (there is no delete-account feature —
that is deliberate: the security log must not be editable). Security logs and flags are retained
for the duration of the laboratory project. When the project is retired, the database is deleted.

## Who sees it

You see your own profile (including the decrypted TIN) on `profile.php`. The administrator sees
security events on the read-only monitoring dashboard — it never shows passwords, answers, OTPs,
or the decrypted TIN. E-mail delivery is through the configured Gmail account, or through the local
spool in the private directory in the lab.

## Your rights

Under RA 10113 you have the right to be informed, to access, to correct or block, to object, to
data portability, to file a complaint, and to be indemnified. Contact the data controller listed
in `docs/01-proposal.md`.
