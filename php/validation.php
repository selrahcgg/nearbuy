<?php
/**
 * Server-side validation for every field (protection: S3).
 *
 * Each validator returns null when the value is acceptable, or the exact
 * error message the user must see. Messages are defined once, here, so the
 * JavaScript checks and this file cannot drift apart.
 */
declare(strict_types=1);

function nb_name_labels(): array
{
    return [
        'id_number'     => 'ID Number',
        'first_name'    => 'First Name',
        'middle_name'   => 'Middle Name',
        'last_name'     => 'Family Name',
        'name_extension'=> 'Name Extension',
    ];
}

/* ------------------------------------------------------------------ */
/* Individual field validators                                         */
/* ------------------------------------------------------------------ */

/** ID Number: xxxx-xxxx (primary key). */
function nb_validate_id_number(string $value): ?string
{
    if ($value === '') {
        return 'ID Number is required.';
    }
    if (!preg_match('/^\d{4}-\d{4}$/', $value)) {
        return 'ID Number must follow the format xxxx-xxxx.';
    }
    return null;
}

/**
 * Name rules (4.5) — letters only, no digits, no specials, no double space,
 * not all caps, no three identical letters in a row, Title Case,
 * 2..(20 + D2) characters.
 */
function nb_validate_name(string $value, string $label, bool $required = true): ?string
{
    $seed = nb_seed();
    $max = $seed['name_max'];

    if ($value === '') {
        return $required ? $label . ' is required.' : null;
    }
    if (preg_match('/[A-Za-z]/', $value) && strtoupper($value) === $value) {
        return 'Do not use all capital letters.';
    }
    if (preg_match('/\d/', $value)) {
        return 'Numbers are not allowed in ' . $label . '.';
    }
    if (preg_match('/[^A-Za-z ]/u', $value)) {
        return 'Special characters are not allowed in ' . $label . '.';
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    if (preg_match('/([A-Za-z])\1\1/i', $value)) {
        return 'Three consecutive identical letters are not allowed.';
    }
    $length = nb_strlen($value);
    if ($length < 2) {
        return $label . ' must be at least 2 characters.';
    }
    if ($length > $max) {
        return $label . ' must not exceed ' . $max . ' characters.';
    }
    if (preg_match('/[a-z]/', $value) === 1 && preg_match('/^[a-z]/', $value) === 1) {
        return 'First letter of your name must be capital.';
    }
    // Title Case: first letter of each word capital, rest small.
    foreach (explode(' ', $value) as $word) {
        if ($word === '') {
            continue;
        }
        $first = mb_substr($word, 0, 1, 'UTF-8');
        $rest  = mb_substr($word, 1, null, 'UTF-8');
        if ($first !== mb_strtoupper($first) || $rest !== mb_strtolower($rest)) {
            return 'Each word must start with a capital letter and the rest must be in lowercase.';
        }
    }
    return null;
}

/** Name Extension dropdown value: '', 'Jr.', 'Sr.' or 'Other'. */
function nb_validate_extension_choice(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    if (!in_array($value, ['Jr.', 'Sr.', 'Other'], true)) {
        return 'Please select a valid name extension.';
    }
    return null;
}

/** The value typed when Name Extension = Other: I, II, III, IV, IX, X … */
function nb_validate_extension_other(string $value): ?string
{
    if ($value === '') {
        return 'Please enter your name extension or choose "Other" only if you have one.';
    }
    if (preg_match('/^\d/', $value)) {
        return 'Numbers are not allowed in Name Extension.';
    }
    if (!preg_match('/^[IVX]+\.?$/', $value)) {
        return 'Name Extension must be a Roman numeral such as I, II, III, IV, IX or X.';
    }
    return null;
}

/**
 * Birthdate: required, real date, not in the future, age >= 18.
 * Returns [errorOrNull, ageOrNull].
 */
function nb_validate_birthdate(string $value): array
{
    if ($value === '') {
        return ['Birthdate is required.', null];
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        || $date->format('Y-m-d') !== $value) {
        return ['Please enter a valid birthdate (YYYY-MM-DD).', null];
    }
    $today = new DateTimeImmutable('today');
    if ($date > $today) {
        return ['Birthdate cannot be in the future.', null];
    }
    $age = (int) $date->diff($today)->y;
    if ($age < 18) {
        return ['You must be at least 18 years old to register.', null];
    }
    return [null, $age];
}

function nb_calculate_age(string $birthdate): ?int
{
    [$err, $age] = nb_validate_birthdate($birthdate);
    return $err === null ? $age : null;
}

/** Purok / Street: letters, digits and spaces, no double spaces, 3–50. */
function nb_validate_street(string $value): ?string
{
    if ($value === '') {
        return 'Purok / Street is required.';
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    if (!preg_match('/^[A-Za-z0-9 ]+$/', $value)) {
        return 'Purok / Street may contain letters, numbers and spaces only.';
    }
    $len = nb_strlen($value);
    if ($len < 3 || $len > 50) {
        return 'Purok / Street must be 3 to 50 characters.';
    }
    return null;
}

/** Barangay / Municipality / Province: letters + spaces, Title Case, 2–50. */
function nb_validate_place(string $value, string $label): ?string
{
    if ($value === '') {
        return $label . ' is required.';
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    if (!preg_match('/^[A-Za-z. -]+$/', $value)) {
        return $label . ' may contain letters and spaces only.';
    }
    if (preg_match('/^[A-Z]{2,}$/u', $value)) {
        return $label . ' must be in Title Case, not all capital letters.';
    }
    foreach (explode(' ', $value) as $word) {
        if ($word === '') {
            continue;
        }
        $first = mb_substr($word, 0, 1, 'UTF-8');
        $rest  = mb_substr($word, 1, null, 'UTF-8');
        if ($first !== mb_strtoupper($first) || $rest !== mb_strtolower($rest)) {
            return $label . ' must be in Title Case (for example, Butuan City).';
        }
    }
    $len = nb_strlen($value);
    if ($len < 2 || $len > 50) {
        return $label . ' must be 2 to 50 characters.';
    }
    return null;
}

function nb_validate_country(string $value): ?string
{
    return nb_validate_place($value, 'Country');
}

function nb_validate_zip(string $value): ?string
{
    if ($value === '') {
        return 'ZIP Code is required.';
    }
    if (!preg_match('/^\d{4}$/', $value)) {
        return 'ZIP Code must be exactly 4 digits.';
    }
    return null;
}

function nb_validate_email(string $value): ?string
{
    if ($value === '') {
        return 'Email is required.';
    }
    if (strpos($value, ' ') !== false) {
        return 'Email must not contain spaces.';
    }
    if (nb_strlen($value) > 100) {
        return 'Email must not exceed 100 characters.';
    }
    if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
        return 'Please enter a valid email address.';
    }
    return null;
}

function nb_validate_username(string $value): ?string
{
    $seed = nb_seed();
    if ($value === '') {
        return 'Username is required.';
    }
    if (!preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $value)) {
        return 'Username must use letters and numbers only and start with a letter.';
    }
    $len = nb_strlen($value);
    if ($len < $seed['username_min']) {
        return 'Username must be at least ' . $seed['username_min'] . ' characters.';
    }
    if ($len > $seed['username_max']) {
        return 'Username must not exceed ' . $seed['username_max'] . ' characters.';
    }
    return null;
}

/** A valid account password (not the strength meter, that is nb_password_score). */
function nb_validate_password(string $value): ?string
{
    $seed = nb_seed();
    if ($value === '') {
        return 'Password is required.';
    }
    $len = nb_strlen($value);
    if ($len < $seed['password_min']) {
        return 'Password must be at least ' . $seed['password_min'] . ' characters.';
    }
    if ($len > $seed['password_max']) {
        return 'Password must not exceed ' . $seed['password_max'] . ' characters.';
    }
    return null;
}

/**
 * Password strength (your call — see Design Decisions).
 * Weak: fails any length class rule below.
 * Medium: >= PASSWORD_MIN, at least two character classes.
 * Strong: >= PASSWORD_MIN + 4, at least three classes.
 * Returns ['label' => 'Weak'|'Medium'|'Strong', 'score' => 0..3].
 */
function nb_password_score(string $value): array
{
    $seed = nb_seed();
    $len = nb_strlen($value);
    $classes = 0;
    $classes += preg_match('/[a-z]/', $value) ? 1 : 0;
    $classes += preg_match('/[A-Z]/', $value) ? 1 : 0;
    $classes += preg_match('/\d/', $value) ? 1 : 0;
    $classes += preg_match('/[^A-Za-z0-9]/', $value) ? 1 : 0;

    if ($len < $seed['password_min'] || $classes < 2) {
        return ['label' => 'Weak', 'score' => 0, 'classes' => $classes];
    }
    if ($len >= $seed['password_min'] + 4 && $classes >= 3) {
        return ['label' => 'Strong', 'score' => 3, 'classes' => $classes];
    }
    return ['label' => 'Medium', 'score' => 2, 'classes' => $classes];
}

/** Security-question answer: 2–50 chars, letters and spaces, no double space. */
function nb_validate_answer(string $value, string $label): ?string
{
    if ($value === '') {
        return $label . ' is required.';
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed in ' . $label . '.';
    }
    if (!preg_match('/^[A-Za-z ]+$/', $value)) {
        return $label . ' may contain letters and spaces only.';
    }
    $len = nb_strlen($value);
    if ($len < 2 || $len > 50) {
        return $label . ' must be 2 to 50 characters.';
    }
    return null;
}

/* ------------------------------------------------------------------ */
/* System fields (NearBuy)                                             */
/* ------------------------------------------------------------------ */

function nb_account_type_options(): array
{
    return [
        'customer' => 'Customer',
        'owner'    => 'Business Owner',
        'both'     => 'Both',
    ];
}

function nb_validate_account_type(string $value): ?string
{
    if (!array_key_exists($value, nb_account_type_options())) {
        return 'Please select a valid account type.';
    }
    return null;
}

/**
 * Mobile number: 11 digits starting with 09. Dashes and spaces are removed
 * first so the browser's own formatting (0917-123-4567) still validates.
 */
function nb_validate_mobile(string $value): ?string
{
    $digits = preg_replace('/\D/', '', $value) ?? '';
    if ($digits === '') {
        return 'Mobile Number is required.';
    }
    if (!preg_match('/^09\d{9}$/', $digits)) {
        return 'Mobile Number must be 11 digits and start with 09.';
    }
    return null;
}

function nb_validate_business_name(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    if (strpos($value, '  ') !== false) {
        return 'Double space is not allowed.';
    }
    if (!preg_match('/^[A-Za-z0-9 .,&\'\-]+$/', $value)) {
        return 'Business Name may contain letters, numbers, spaces and . , & \' - only.';
    }
    if (nb_strlen($value) < 2 || nb_strlen($value) > 60) {
        return 'Business Name must be 2 to 60 characters.';
    }
    return null;
}

function nb_business_category_options(): array
{
    return [
        'food'     => 'Food and Beverage',
        'retail'   => 'Retail and Sari-sari',
        'services' => 'Services and Repair',
        'health'   => 'Health and Wellness',
        'agri'     => 'Agriculture and Fisheries',
        'tech'     => 'Technology and Online',
    ];
}

function nb_validate_business_category(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    if (!array_key_exists($value, nb_business_category_options())) {
        return 'Please select a valid business category.';
    }
    return null;
}

/**
 * TIN — formatted number 000-000-000-00000, encrypted with AES-256 at rest.
 * Optional, but if the user is a business owner it should be provided.
 */
function nb_validate_tin(string $value): ?string
{
    if ($value === '') {
        return null;
    }
    // Normalise first: accept 000-000-000-000 (12 digits) or the 14-digit BIR form.
    $digits = preg_replace('/\D/', '', $value) ?? '';
    if (strlen($digits) !== 12 && strlen($digits) !== 14) {
        return 'TIN must follow the format 000-000-000-000.';
    }
    return null;
}

function nb_format_mobile(string $digits): string
{
    $digits = preg_replace('/\D/', '', $digits) ?? '';
    if (strlen($digits) === 11) {
        return substr($digits, 0, 4) . '-' . substr($digits, 4, 3) . '-' . substr($digits, 7);
    }
    return $digits;
}

function nb_format_tin(string $value): string
{
    $digits = preg_replace('/\D/', '', $value) ?? '';
    if (strlen($digits) === 12) {
        return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6, 3) . '-' . substr($digits, 9, 3);
    }
    if (strlen($digits) === 14) {
        return substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6, 3) . '-' . substr($digits, 9, 5);
    }
    return $value;
}

/* ------------------------------------------------------------------ */
/* Whole form                                                          */
/* ------------------------------------------------------------------ */

/**
 * Validate the complete registration payload.
 * Returns [array field => message, array clean values].
 */
function nb_validate_registration(array $in): array
{
    $errors = [];
    $clean = [];

    $clean['id_number'] = trim((string) ($in['id_number'] ?? ''));
    $errors['id_number'] = nb_validate_id_number($clean['id_number']);

    foreach (['first_name' => 'First Name', 'middle_name' => 'Middle Name', 'last_name' => 'Family Name'] as $key => $label) {
        $clean[$key] = trim((string) ($in[$key] ?? ''));
        $errors[$key] = nb_validate_name($clean[$key], $label, $key !== 'middle_name');
    }

    $clean['name_extension'] = (string) ($in['name_extension'] ?? '');
    $clean['name_extension_other'] = trim((string) ($in['name_extension_other'] ?? ''));
    $errors['name_extension'] = nb_validate_extension_choice($clean['name_extension']);
    if ($errors['name_extension'] === null && $clean['name_extension'] === 'Other') {
        $errors['name_extension_other'] = nb_validate_extension_other($clean['name_extension_other']);
    } else {
        $errors['name_extension_other'] = null;
    }

    $clean['birthdate'] = trim((string) ($in['birthdate'] ?? ''));
    [$bdErr, $age] = nb_validate_birthdate($clean['birthdate']);
    $errors['birthdate'] = $bdErr;
    $clean['age'] = $age;

    $clean['street'] = trim((string) ($in['street'] ?? ''));
    $errors['street'] = nb_validate_street($clean['street']);
    foreach (['barangay' => 'Barangay', 'city' => 'Municipality / City', 'province' => 'Province'] as $key => $label) {
        $clean[$key] = trim((string) ($in[$key] ?? ''));
        $errors[$key] = nb_validate_place($clean[$key], $label);
    }
    $clean['country'] = trim((string) ($in['country'] ?? ''));
    $errors['country'] = nb_validate_country($clean['country']);
    $clean['zip_code'] = trim((string) ($in['zip_code'] ?? ''));
    $errors['zip_code'] = nb_validate_zip($clean['zip_code']);

    $clean['email'] = strtolower(trim((string) ($in['email'] ?? '')));
    $errors['email'] = nb_validate_email($clean['email']);

    $clean['username'] = trim((string) ($in['username'] ?? ''));
    $errors['username'] = nb_validate_username($clean['username']);

    $clean['password'] = (string) ($in['password'] ?? '');
    $clean['password_confirm'] = (string) ($in['password_confirm'] ?? '');
    $errors['password'] = nb_validate_password($clean['password']);
    if ($errors['password'] === null && nb_password_score($clean['password'])['label'] === 'Weak') {
        $errors['password'] = 'Your password is too weak. Use at least '
            . nb_seed()['password_min'] . ' characters with upper case, lower case, numbers or symbols.';
    }
    if ($clean['password_confirm'] === '') {
        $errors['password_confirm'] = 'Re-enter Password is required.';
    } elseif ($errors['password'] === null && $clean['password'] !== $clean['password_confirm']) {
        $errors['password_confirm'] = 'Passwords do not match.';
    } else {
        $errors['password_confirm'] = null;
    }

    // Security answers (seeded questions) — labels A/B/C.
    foreach (['answer_a', 'answer_b', 'answer_c'] as $key) {
        $clean[$key] = trim((string) ($in[$key] ?? ''));
        $clean[$key . '_confirm'] = trim((string) ($in[$key . '_confirm'] ?? ''));
        $label = 'Your Answer';
        $errors[$key] = nb_validate_answer($clean[$key], $label);
        if ($clean[$key . '_confirm'] === '') {
            $errors[$key . '_confirm'] = 'Re-enter Answer is required.';
        } elseif (strcasecmp($clean[$key], $clean[$key . '_confirm']) !== 0) {
            $errors[$key . '_confirm'] = 'Answers do not match.';
        } else {
            $errors[$key . '_confirm'] = null;
        }
    }

    // NearBuy system fields.
    $clean['account_type'] = (string) ($in['account_type'] ?? '');
    $errors['account_type'] = nb_validate_account_type($clean['account_type']);
    $clean['mobile_number'] = trim((string) ($in['mobile_number'] ?? ''));
    $errors['mobile_number'] = nb_validate_mobile($clean['mobile_number']);
    $clean['business_name'] = trim((string) ($in['business_name'] ?? ''));
    $errors['business_name'] = nb_validate_business_name($clean['business_name']);
    $clean['business_category'] = (string) ($in['business_category'] ?? '');
    $errors['business_category'] = nb_validate_business_category($clean['business_category']);
    $clean['tin'] = trim((string) ($in['tin'] ?? ''));
    $errors['tin'] = nb_validate_tin($clean['tin']);

    // Privacy consent.
    $clean['privacy_consent'] = !empty($in['privacy_consent']);
    $errors['privacy_consent'] = $clean['privacy_consent']
        ? null
        : 'You must agree to the Privacy Notice to register.';

    return [$errors, $clean];
}

function nb_has_errors(array $errors): bool
{
    foreach ($errors as $msg) {
        if (is_string($msg) && $msg !== '') {
            return true;
        }
    }
    return false;
}