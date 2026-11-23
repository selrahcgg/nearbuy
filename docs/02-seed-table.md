# NearBuy — Seed Table (all values derive from the student number)

Handout: only the last two digits of the student number are used — **D1** = second-to-last digit,
**D2** = last digit.

For the committed/lab student number `2023-00147` (D1 = 4, D2 = 7):

| Seed value | Formula | Value | Handout meaning |
|---|---|---|---|
| `student_no` | — | `2023-00147` | Your real number goes here in the live config |
| `d1` | second-to-last digit | 4 | Derived |
| `d2` | last digit | 7 | Derived |
| `username_min` | `6 + (D1 % 3)` | 7 | Minimum username length (handout: 7–18) |
| `username_max` | `16 + (D2 % 5)` | 18 | Maximum username length |
| `password_min` | `8 + (D2 % 4)` | 11 | Minimum password length (handout: 11) |
| `password_max` | 64 | 64 | Maximum password length |
| `name_max` | `20 + D2` | 27 | Maximum length of any name field (handout: 27) |
| `forgot_after` | `2 + (D1 % 2)` | 2 | Failed log-ins after which the Forgot Password link appears (handout: 2) |
| `lock_tier1` | `15 + D1` | 19 | Lockout after 3 failures (handout: 19 s) |
| `lock_tier2` | `30 + 2·D1` | 38 | Lockout after 6 failures (handout: 38 s) |
| `lock_tier3` | `60 + 4·D1` | 76 | Lockout after 9 failures (handout: 76 s) |
| `otp_minutes` | `3 + (D2 % 3)` | 4 | OTP lifetime, stated in the e-mail (handout: 4 min) |
| `idle_minutes` | `5 + (D1 % 5)` | 9 | Session idle timeout (handout: 9 min) |
| `ip_threshold` | `8 + D2` | 15 | Failures from one IP within 10 minutes before blocking (handout: 15) |
| `ip_window_minutes` | 10 | 10 | IP failure window |
| `ip_block_minutes` | 10 | 10 | IP block duration |
| `otp_max_attempts` | 3 | 3 | Wrong OTP entries before the code is cancelled |
| `otp_resend_seconds` | 60 | 60 | Resend cooldown |
| `otp_resend_limit` | 3 | 3 | Maximum resends per 15 minutes |
| `otp_resend_window` | 15 | 15 | Resend window |
| `question_a` | `(D2 % 8) + 1` | 8 | Seeded security question A |
| `question_b` | `((D2 + 3) % 8) + 1` | 3 | Seeded security question B |
| `question_c` | `((D2 + 5) % 8) + 1` | 5 | Seeded security question C |

With `2023-00147`: lockout 19/38/76 s, OTP 4 minutes, idle 9 minutes, IP threshold 15,
Forgot Password after 2 failures, questions Q8 / Q3 / Q5 — every value the handout quotes.

The seeded questions come from `nb_auth_question_bank()` in `php/seed.php`; the seeded test data in
`sql/seed.sql` uses **question A = Q8, question B = Q3, question C = Q5** and answers
`adobo` / `mrs reyes` / `mabini street` (lowercased) for `jdelacruz`,
`sinigang` / `mr santos` / `rizal street` for `mreyes`,
`adobo` / `admin teacher` / `admin street` for `admin`.
