# NearBuy — Error Message Mapping

Every message shown by the server is produced by one of the validators/handlers, so this table maps
each exact message to the field and page that displays it. Client-side messages (in
`js/main.js`) are mirrors of these and are used only when JavaScript is on.

## Registration (`register.php`)

| Field | Server message(s) | Page |
|---|---|---|
| `id_number` | `ID Number is required.` `ID Number must follow the format xxxx-xxxx.` `This ID Number is already registered.` | Registration |
| `birthdate` | `Birthdate is required.` `Please enter a valid birthdate (YYYY-MM-DD).` `Birthdate cannot be in the future.` `You must be at least 18 years old to register.` | Registration |
| `first_name` | `First Name is required.` `Do not use all capital letters.` `Numbers are not allowed in First Name.` `Special characters are not allowed in First Name.` `Double space is not allowed.` `Three consecutive identical letters are not allowed.` `First Name must be at least 2 characters.` `First Name must not exceed 27 characters.` `First letter of your name must be capital.` `Each word must start with a capital letter and the rest must be in lowercase.` | Registration |
| `middle_name` | Same set, with `Middle Name` instead of `First Name`. | Registration |
| `last_name` | Same set, with `Family Name`. | Registration |
| `name_extension_other` | `Please enter your name extension or choose "Other" only if you have one.` `Name Extension must be a Roman numeral such as I, II, III, IV, IX or X.` | Registration |
| `street` | `Purok / Street is required.` `Double space is not allowed.` `Purok / Street may contain letters, numbers and spaces only.` `Purok / Street must be 3 to 50 characters.` | Registration |
| `barangay` / `city` / `province` / `country` | `<Label> is required.` `Double space is not allowed.` `<Label> may contain letters and spaces only.` `<Label> must be in Title Case, not all capital letters.` `<Label> must be in Title Case (for example, Butuan City).` `<Label> must be 2 to 50 characters.` | Registration |
| `zip_code` | `ZIP Code is required.` `ZIP Code must be exactly 4 digits.` | Registration |
| `email` | `Email is required.` `Email must not contain spaces.` `Email must not exceed 100 characters.` `Please enter a valid email address.` `This email is already registered.` | Registration |
| `username` | `Username is required.` `Username must use letters and numbers only and start with a letter.` `Username must be at least 7 characters.` `Username must not exceed 18 characters.` `This username is already taken.` `You have reached the limit of 3 resends in 15 minutes. Please try again later.` (resend-specific) | Registration |
| `password` | `Password is required.` `Password must be at least 11 characters.` `Password must not exceed 64 characters.` `Your password is too weak. Use at least 11 characters with upper case, lower case, numbers or symbols.` | Registration |
| `password_confirm` | `Re-enter Password is required.` `Passwords do not match.` | Registration |
| `answer_a` / `answer_b` / `answer_c` | `Your Answer is required.` `Your Answer may contain letters and spaces only.` `Your Answer must be 2 to 50 characters.` `Double space is not allowed in Your Answer.` | Registration |
| `answer_a_confirm` / … | `Re-enter Answer is required.` `Answers do not match.` | Registration |
| `account_type` | `Please select a valid account type.` | Registration |
| `mobile_number` | `Mobile Number is required.` `Mobile Number must be 11 digits and start with 09.` | Registration |
| `business_name` | `Business Name is required.` `Business Name may contain letters, numbers, spaces and . , & - only.` `Business Name must be 2 to 60 characters.` | Registration |
| `business_category` | `Please select a valid business category.` | Registration |
| `tin` | `TIN must follow the format 000-000-000-000.` | Registration |
| `privacy_consent` | `You must agree to the Privacy Notice to register.` | Registration |
| `captcha` | `The CAPTCHA code is incorrect. Please try the new code.` | Registration |
| `form` (generic) | `This ID Number is already registered.` / `This username is already taken.` / `We could not save your registration. Please try again.` | Registration |
| honeypot | silent refusal (no message; the honeypot input is not displayed) | Registration |

## Log-in (`login.php`)

| Field | Server message(s) | Page |
|---|---|---|
| `username` | `Username is required.` `Invalid username or password.` | Log-in |
| `password` | `Password is required.` `Invalid username or password.` | Log-in |
| `captcha` | `The CAPTCHA code is incorrect. Please try the new code.` | Log-in |
| `form` | `Too many failed attempts from your network. This IP is blocked for N more seconds.` `Invalid username or password. The account is locked for N seconds because of repeated failures.` `Please verify your e-mail address before logging in.` | Log-in |

## Forgot password (`forgot_password.php`)

| Field | Server message(s) | Page |
|---|---|---|
| `username` | `Username is required.` | Identify stage |
| `captcha` | `The CAPTCHA code is incorrect. Please try the new code.` | Identify stage |
| `form` | `Too many failed attempts from your network. This IP is blocked for N more seconds.` `Your answer is incorrect.` `Your answer is incorrect. The account is locked for N seconds because of repeated failures.` | Question stage |
| `answer` / `answer_confirm` | Same set as registration, plus `Your answer is incorrect.` | Question stage |
| `question_id` | `Please choose one of your security questions.` | Question stage |
| `form` (final) | `Please wait N seconds before requesting a new code.` (OTP page) | — |

## OTP step (`verify_otp.php`)

| Field | Server message(s) | Page |
|---|---|---|
| `otp` | `Please enter the 6-digit code from your e-mail.` `This code has expired. Please request a new one.` `This code has already been used. Please request a new one.` `This code is no longer valid. Please request a new one.` `The code you entered is incorrect. You have N attempt(s) left.` `Three incorrect codes cancelled this OTP. Please request a new one.` `Your verification step expired. Please start again.` | OTP step |
| `action` resend | Flash: `A new 6-digit code was sent. The previous code no longer works.` `You have reached the limit of 3 resends in 15 minutes. Please try again later.` `Please wait N seconds before requesting a new code.` | OTP step |

## Change password (`change_password.php`)

| Field | Server message(s) | Page |
|---|---|---|
| `password` | `Enter Password is required.` `Password must be at least 11 characters.` `Your password is too weak. Use at least 11 characters with upper case, lower case, numbers or symbols.` `You cannot reuse a recent password.` | Change Password |
| `password_confirm` | `Re-enter Password is required.` `Mismatch Password.` | Change Password |

## Dashboard

Empty states on the tables:
- Top IPs: `No failed log-ins in the last 24 hours.`
- Flags: `No flags yet. Run the monitoring script to scan the last 24 hours.`
- Events: `No events match these filters.`

## Where flash messages come from

- `register.php`: `A 6-digit code was sent to your email address.`
- `verify_otp.php`: `Code verified.` → redirect to log-in (login) or login → `You are signed in.`
- `change_password.php`: `Successfully Change Password.`
- `logout.php`: `You have been logged out.`
- `login.php?timeout=1`: `Your session ended after 9 minutes of inactivity. Please log in again.`
- Unknown URL: `Page Not Found` + `The page you asked for does not exist. Check the address, or use the links above.`
