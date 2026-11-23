<?php
/**
 * One-time passwords: creation, resend limits, verification and cancellation.
 *
 * Rules from section 6 of the handout:
 *   - six digits from random_int()
 *   - stored hashed, with purpose, expiry and attempt counter
 *   - expires after the seeded number of minutes
 *   - three wrong entries cancel the code
 *   - single use; requesting a new code cancels the previous one
 *   - resend: 60-second cooldown, maximum 3 resends per 15 minutes
 */
declare(strict_types=1);

function nb_otp_seconds_left(array $otp): int
{
    $expires = strtotime((string) $otp['expires_at']);
    return max(0, $expires - time());
}

function nb_otp_mask_email(?string $email): string
{
    $email = (string) $email;
    $at = strpos($email, '@');
    if ($at === false || $at < 1) {
        return 'your registered email address';
    }
    $local = substr($email, 0, $at);
    $domain = substr($email, $at);
    return mb_substr($local, 0, 1) . str_repeat('*', max(2, min(5, mb_strlen($local) - 1))) . $domain;
}

/**
 * How many sends happened in the 15-minute window, and can the user resend now?
 */
function nb_otp_send_state(string $username, string $purpose): array
{
    $seed = nb_seed();
    $since = date('Y-m-d H:i:s', time() - ($seed['otp_resend_window'] * 60));
    $count = (int) nb_scalar(
        'SELECT COUNT(*) FROM otp_sends WHERE username = ? AND purpose = ? AND sent_at >= ?',
        [$username, $purpose, $since]
    );
    $last = nb_scalar(
        'SELECT MAX(sent_at) FROM otp_sends WHERE username = ? AND purpose = ?',
        [$username, $purpose]
    );
    $remaining = 0;
    if ($last !== null && $last !== false && $last !== '') {
        $remaining = max(0, $seed['otp_resend_seconds'] - (time() - (int) strtotime((string) $last)));
    }
    $limitReached = $count >= (1 + $seed['otp_resend_limit']);
    return [
        'count' => $count,
        'limit' => 1 + $seed['otp_resend_limit'],
        'remaining' => $remaining,
        'limit_reached' => $limitReached,
        'can_resend' => $remaining === 0 && !$limitReached,
    ];
}

/**
 * Create and email a fresh OTP. Cancels all older active codes for the same
 * username and purpose first.
 *
 * Returns: ok, message, otp (row), expires_at (unix), mail (result), state.
 */
function nb_otp_create(
    string $username,
    ?string $idNumber,
    string $purpose,
    string $email,
    bool $isResend = false
): array {
    $seed = nb_seed();
    $state = nb_otp_send_state($username, $purpose);
    if ($isResend) {
        if ($state['limit_reached']) {
            return [
                'ok' => false,
                'message' => 'You have reached the limit of 3 resends in 15 minutes. Please try again later.',
                'state' => $state,
            ];
        }
        if ($state['remaining'] > 0) {
            return [
                'ok' => false,
                'message' => 'Please wait ' . $state['remaining'] . ' seconds before requesting a new code.',
                'state' => $state,
            ];
        }
    }

    // Single use: requesting a new OTP always kills the previous one.
    nb_execute(
        'UPDATE otps SET cancelled = 1 WHERE username = ? AND purpose = ? AND used = 0 AND cancelled = 0',
        [$username, $purpose]
    );

    $code = (string) random_int(100000, 999999);
    $expiresAt = time() + ($seed['otp_minutes'] * 60);
    $expiresSql = date('Y-m-d H:i:s', $expiresAt);

    nb_execute(
        'INSERT INTO otps (id_number, username, purpose, code_hash, attempts, cancelled, used, expires_at, ip_address, created_at)
         VALUES (?, ?, ?, ?, 0, 0, 0, ?, ?, ?)',
        [
            $idNumber,
            substr($username, 0, 150),
            $purpose,
            password_hash($code, PASSWORD_DEFAULT),
            $expiresSql,
            nb_client_ip(),
            nb_now(),
        ]
    );
    $otpId = (int) nb_db()->lastInsertId();

    nb_execute(
        'INSERT INTO otp_sends (username, purpose, ip_address, is_resend, sent_at) VALUES (?, ?, ?, ?, ?)',
        [substr($username, 0, 150), $purpose, nb_client_ip(), $isResend ? 1 : 0, nb_now()]
    );

    $mail = nb_send_otp_email($email, $username, $purpose, $code, $expiresAt);

    $otp = nb_fetch('SELECT * FROM otps WHERE id = ?', [$otpId]);
    if ($mail['ok']) {
        nb_log('OTP_SENT', [
            'username' => $username,
            'user_id'  => $idNumber,
            'details'  => json_encode([
                'purpose' => $purpose,
                'otp_id' => $otpId,
                'expires_at' => $expiresSql,
                'is_resend' => $isResend,
                'transport' => $mail['transport'],
            ], JSON_UNESCAPED_SLASHES),
        ]);
    } else {
        nb_log('OTP_SEND_FAILED', [
            'username' => $username,
            'user_id'  => $idNumber,
            'details'  => json_encode([
                'purpose' => $purpose,
                'otp_id' => $otpId,
                'error' => $mail['error'] ?? 'unknown',
            ], JSON_UNESCAPED_SLASHES),
        ]);
    }

    return [
        'ok' => true,
        'message' => $mail['ok']
            ? 'A 6-digit code was sent to your email address.'
            : 'The code was created but the email could not be sent. Please use "Resend OTP".',
        'otp' => $otp,
        'expires_at' => $expiresAt,
        'mail' => $mail,
        'state' => nb_otp_send_state($username, $purpose),
    ];
}

/**
 * Verify a code. Returns ok plus a user-facing message and a reason code.
 */
function nb_otp_verify(string $username, string $purpose, string $code): array
{
    $otp = nb_fetch(
        'SELECT * FROM otps WHERE username = ? AND purpose = ? ORDER BY id DESC LIMIT 1',
        [$username, $purpose]
    );
    if ($otp === null) {
        nb_log('OTP_FAILED', [
            'username' => $username,
            'details'  => json_encode(['purpose' => $purpose, 'reason' => 'no_active_code'], JSON_UNESCAPED_SLASHES),
        ]);
        return ['ok' => false, 'reason' => 'missing', 'message' => 'No active code was found. Please request a new one.'];
    }
    if ((int) $otp['used'] === 1) {
        nb_log('OTP_FAILED', [
            'username' => $username,
            'details'  => json_encode(['purpose' => $purpose, 'reason' => 'already_used'], JSON_UNESCAPED_SLASHES),
        ]);
        return ['ok' => false, 'reason' => 'used', 'message' => 'This code has already been used. Please request a new one.'];
    }
    if ((int) $otp['cancelled'] === 1) {
        nb_log('OTP_FAILED', [
            'username' => $username,
            'details'  => json_encode(['purpose' => $purpose, 'reason' => 'cancelled'], JSON_UNESCAPED_SLASHES),
        ]);
        return ['ok' => false, 'reason' => 'cancelled', 'message' => 'This code is no longer valid. Please request a new one.'];
    }
    if (strtotime((string) $otp['expires_at']) < time()) {
        nb_execute('UPDATE otps SET cancelled = 1 WHERE id = ?', [$otp['id']]);
        nb_log('OTP_FAILED', [
            'username' => $username,
            'details'  => json_encode(['purpose' => $purpose, 'reason' => 'expired'], JSON_UNESCAPED_SLASHES),
        ]);
        return ['ok' => false, 'reason' => 'expired', 'message' => 'This code has expired. Please request a new one.'];
    }
    if ((int) $otp['attempts'] >= 3) {
        nb_execute('UPDATE otps SET cancelled = 1 WHERE id = ?', [$otp['id']]);
        return ['ok' => false, 'reason' => 'attempts', 'message' => 'Too many incorrect codes. Please request a new one.'];
    }

    if (!password_verify($code, (string) $otp['code_hash'])) {
        $attempts = (int) $otp['attempts'] + 1;
        $cancelled = $attempts >= 3 ? 1 : 0;
        nb_execute('UPDATE otps SET attempts = ?, cancelled = ? WHERE id = ?', [$attempts, $cancelled, $otp['id']]);
        nb_log('OTP_FAILED', [
            'username' => $username,
            'details'  => json_encode([
                'purpose' => $purpose,
                'reason' => 'wrong_code',
                'attempt' => $attempts,
                'cancelled' => (bool) $cancelled,
            ], JSON_UNESCAPED_SLASHES),
        ]);
        return [
            'ok' => false,
            'reason' => 'wrong',
            'message' => $cancelled
                ? 'Three incorrect codes cancelled this OTP. Please request a new one.'
                : 'The code you entered is incorrect. You have ' . (3 - $attempts) . ' attempt(s) left.',
        ];
    }

    nb_execute('UPDATE otps SET used = 1 WHERE id = ?', [$otp['id']]);
    return ['ok' => true, 'reason' => 'verified', 'message' => 'Code verified.', 'otp' => $otp];
}

/** Cancel every active code for an account/purpose (used when abandoning a flow). */
function nb_otp_cancel_all(string $username, ?string $purpose = null): void
{
    if ($purpose === null) {
        nb_execute('UPDATE otps SET cancelled = 1 WHERE username = ? AND used = 0 AND cancelled = 0', [$username]);
    } else {
        nb_execute('UPDATE otps SET cancelled = 1 WHERE username = ? AND purpose = ? AND used = 0 AND cancelled = 0', [$username, $purpose]);
    }
}

/** The pending OTP step lives in the session for at most 15 minutes. */
function nb_pending_otp(): ?array
{
    $pending = $_SESSION['pending_otp'] ?? null;
    if (!is_array($pending) || empty($pending['purpose']) || empty($pending['username'])) {
        return null;
    }
    if (time() - (int) ($pending['started_at'] ?? 0) > 900) {
        unset($_SESSION['pending_otp']);
        return null;
    }
    return $pending;
}

function nb_pending_clear(): void
{
    unset($_SESSION['pending_otp']);
}

function nb_pending_redirect_target(?array $pending): string
{
    $purpose = $pending['purpose'] ?? '';
    return match ($purpose) {
        'register' => 'register.php',
        'reset' => 'forgot_password.php',
        default => 'login.php',
    };
}