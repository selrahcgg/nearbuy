# NearBuy — Personal Seed Table

**D1 = 5** (second-to-last digit) · **D2 = 6** (last digit).

Only the last two digits of the student number are used. The full number lives only in the private
config (`C:\xampp\nearbuy-private\config.php`, outside the web root, never committed); the
committed sample (`config/config.sample.php`) holds the fake value `2023-00056`.

| Parameter | Formula | Value |
|---|---|---|
| D1 | second-to-last digit of the student number | **5** |
| D2 | last digit of the student number | **6** |
| Minimum username length | `6 + (D1 % 3)` | **8** |
| Maximum username length | `16 + (D2 % 5)` | **17** |
| Minimum password length | `8 + (D2 % 4)` | **10** |
| Maximum password length | fixed | 64 |
| Maximum name-field length | `20 + D2` | **26** |
| Failed log-ins before Forgot Password appears | `2 + (D1 % 2)` | **3** |
| Lockout tier 1 | `15 + D1` | **20 seconds** |
| Lockout tier 2 | `30 + (2 × D1)` | **40 seconds** |
| Lockout tier 3 | `60 + (4 × D1)` | **80 seconds** |
| OTP expiration | `3 + (D2 % 3)` | **3 minutes** |
| Idle session timeout | `5 + (D1 % 5)` | **5 minutes** |
| IP block threshold | `8 + D2` | **14 failures** |
| IP monitoring window | fixed | 10 minutes |
| IP block duration | fixed | 10 minutes |
| Security question A | `(D2 % 8) + 1` | **Q7** |
| Security question B | `((D2 + 3) % 8) + 1` | **Q2** |
| Security question C | `((D2 + 5) % 8) + 1` | **Q4** |
| OTP wrong-entry limit | fixed | 3 (then the code is cancelled) |
| OTP resend cooldown | fixed | 60 seconds |
| OTP resend limit | fixed | 3 per 15 minutes |

## Single source of truth

Every value above is computed once, in `php/seed.php` (`nb_seed()`), from `seed.student_no`:

- PHP validation (`php/validation.php`, `php/users.php`, `php/otp.php`, the page handlers) reads
  `nb_seed()` directly.
- The browser form receives the same values as `data-*` attributes rendered by `register.php` /
  `change_password.php`, and `js/main.js` reads them (its own literals are only a last-resort
  default; the server is authoritative).
- The SQL generator `scripts/make_seed.php` reads `nb_seed()`, so `sql/seed.sql` and
  `sql/nearbuy_dump.sql` carry the same values (lock seconds in the log events, IP threshold, and
  the seeded questions).
- This document and `docs/NearBuy-Documentation.docx` are generated from the same table.

There is no second hardcoded copy of the seed and no fallback that silently substitutes another
student's number: if `seed.student_no` is missing or malformed, `nb_seed()` throws and the app
refuses to run.

## Seeded security questions and answers

The questions come from the project's bank in `php/seed.php` (`nb_auth_question_bank()`):

- **Q7** — What was the name of your elementary school?
- **Q2** — Who was your best friend in elementary school?
- **Q4** — What is your mother's maiden first name?

Seeded answers (stored lowercased and hashed; answers are case-insensitive at recovery time):

| Username | Q7 | Q2 | Q4 |
|---|---|---|---|
| `admin` | adobo | admin teacher | admin street |
| `jdelacruz` | adobo | mrs reyes | mabini street |
| `mreyes` | sinigang | mr santos | rizal street |
