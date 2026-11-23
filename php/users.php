<?php
/**
 * Account state: progressive lockout, IP blocking, password history and alerts.
 */
declare(strict_types=1);

function nb_user_by_username(string $username): ?array
{
    return nb_fetch('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
}

function nb_user_by_id(string $idNumber): ?array
{
    return nb_fetch('SELECT * FROM users WHERE id_number = ? LIMIT 1', [$idNumber]);
}

function nb_user_questions(string $idNumber): array
{
    return nb_fetch_all(
        'SELECT question_id, question_text FROM auth_answers WHERE id_number = ? ORDER BY question_id',
        [$idNumber]
    );
}

function nb_account_lock_seconds(?array $user): int
{
    if ($user === null || empty($user['locked_until'])) {
        return 0;
    }
    $until = (int) strtotime((string) $user['locked_until']);
    return max(0, $until - time());
}

function nb_ip_block_row(): ?array
{
    return nb_fetch('SELECT * FROM ip_blocks WHERE ip_address = ? LIMIT 1', [nb_client_ip()]);
}

function nb_ip_block_seconds(): int
{
    $row = nb_ip_block_row();
    if ($row === null || empty($row['blocked_until'])) {
        return 0;
    }
    return max(0, (int) strtotime((string) $row['blocked_until']) - time());
}

/**
 * Log a failed authentication attempt, advance the account lockout tier and
 * update the per-IP failure window.
 *
 * $phase: 'login' or 'reset_answer' (both count toward the same lockout).
 */
function nb_note_login_failure(?array $user, string $usernameTyped, string $phase = 'login'): array
{
    $seed = nb_seed();
    nb_log('LOGIN_FAILED', [
        'username' => $usernameTyped,
        'user_id'  => $user['id_number'] ?? null,
        'details'  => json_encode(['phase' => $phase], JSON_UNESCAPED_SLASHES),
    ]);

    $_SESSION['login_failures'] = (int) ($_SESSION['login_failures'] ?? 0) + 1;

    $result = [
        'tier' => 0,
        'locked' => false,
        'seconds' => 0,
        'failures' => 0,
        'ip_blocked' => false,
        'ip_seconds' => 0,
        'alert_sent' => false,
    ];

    if ($user !== null) {
        $failures = (int) $user['failed_logins'] + 1;
        $tier = $failures >= 9 ? 3 : ($failures >= 6 ? 2 : ($failures >= 3 ? 1 : 0));
        $previousTier = (int) ($user['lockout_tier'] ?? 0);
        $seconds = match ($tier) {
            1 => $seed['lock_tier1'],
            2 => $seed['lock_tier2'],
            3 => $seed['lock_tier3'],
            default => 0,
        };
        $lockedUntil = $seconds > 0 ? date('Y-m-d H:i:s', time() + $seconds) : null;
        $storedTier = max($previousTier, $tier);

        nb_execute(
            'UPDATE users SET failed_logins = ?, lockout_tier = ?, locked_until = ?, updated_at = ? WHERE id_number = ?',
            [$failures, $storedTier, $lockedUntil, nb_now(), $user['id_number']]
        );

        $result['failures'] = $failures;
        $result['tier'] = $tier;
        $result['seconds'] = $seconds;
        $result['locked'] = $seconds > 0;

        if ($tier > 0 && $tier > $previousTier) {
            nb_log('LOCKOUT_TIER_' . $tier, [
                'username' => $user['username'],
                'user_id'  => $user['id_number'],
                'details'  => json_encode([
                    'failed_attempts' => $failures,
                    'lock_seconds' => $seconds,
                ], JSON_UNESCAPED_SLASHES),
            ]);
            $result['alert_sent'] = nb_send_lockout_alert_and_log($user, $failures, $tier);
        } elseif ($tier > 0) {
            // Same tier: the lock is refreshed, but the owner is not emailed again.
            $result['alert_sent'] = false;
        }
    }

    $ip = nb_register_ip_failure();
    $result['ip_blocked'] = $ip['blocked'];
    $result['ip_seconds'] = $ip['seconds'];
    return $result;
}

/**
 * Count LOGIN_FAILED for this IP in the seeded window. At the threshold,
 * block the IP for the seeded number of minutes and log IP_BLOCKED once.
 */
function nb_register_ip_failure(): array
{
    $seed = nb_seed();
    $ip = nb_client_ip();
    $since = date('Y-m-d H:i:s', time() - ($seed['ip_window_minutes'] * 60));
    $failures = (int) nb_scalar(
        "SELECT COUNT(*) FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND ip_address = ? AND created_at >= ?",
        [$ip, $since]
    );

    if ($failures < $seed['ip_threshold']) {
        return ['blocked' => false, 'seconds' => 0, 'failures' => $failures];
    }

    $existing = nb_ip_block_row();
    $wasBlocked = $existing !== null
        && !empty($existing['blocked_until'])
        && (int) strtotime((string) $existing['blocked_until']) > time();

    $seconds = $seed['ip_block_minutes'] * 60;
    $until = date('Y-m-d H:i:s', time() + $seconds);
    if ($existing === null) {
        nb_execute(
            'INSERT INTO ip_blocks (ip_address, failure_count, first_failure_at, last_failure_at, blocked_until, created_at)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$ip, $failures, $since, nb_now(), $until, nb_now()]
        );
    } else {
        nb_execute(
            'UPDATE ip_blocks SET failure_count = ?, last_failure_at = ?, blocked_until = ? WHERE ip_address = ?',
            [$failures, nb_now(), $until, $ip]
        );
    }

    if (!$wasBlocked) {
        nb_log('IP_BLOCKED', [
            'details' => json_encode([
                'ip' => $ip,
                'failures_in_window' => $failures,
                'threshold' => $seed['ip_threshold'],
                'window_minutes' => $seed['ip_window_minutes'],
                'block_minutes' => $seed['ip_block_minutes'],
            ], JSON_UNESCAPED_SLASHES),
        ]);
    }

    return ['blocked' => true, 'seconds' => $seconds, 'failures' => $failures];
}

function nb_send_lockout_alert_and_log(array $user, int $attempts, int $tier): bool
{
    $mail = nb_send_lockout_alert($user, $attempts, $tier);
    if ($mail['ok']) {
        nb_log('ALERT_EMAIL_SENT', [
            'username' => $user['username'],
            'user_id'  => $user['id_number'],
            'details'  => json_encode([
                'alert' => 'lockout',
                'tier' => $tier,
                'failed_attempts' => $attempts,
                'transport' => $mail['transport'],
            ], JSON_UNESCAPED_SLASHES),
        ]);
        return true;
    }
    nb_log('ALERT_EMAIL_FAILED', [
        'username' => $user['username'],
        'user_id'  => $user['id_number'],
        'details'  => json_encode(['alert' => 'lockout', 'tier' => $tier, 'error' => $mail['error'] ?? 'unknown'], JSON_UNESCAPED_SLASHES),
    ]);
    return false;
}

function nb_reset_login_counters(array $user): void
{
    nb_execute(
        'UPDATE users SET failed_logins = 0, lockout_tier = 0, locked_until = NULL, updated_at = ? WHERE id_number = ?',
        [nb_now(), $user['id_number']]
    );
    $_SESSION['login_failures'] = 0;
}

/* ------------------------------------------------------------------ */
/* Password history (last 3)                                           */
/* ------------------------------------------------------------------ */

function nb_password_history_record(string $idNumber, string $hash): void
{
    nb_execute(
        'INSERT INTO password_history (id_number, password_hash, created_at) VALUES (?, ?, ?)',
        [$idNumber, $hash, nb_now()]
    );
    $rows = nb_fetch_all(
        'SELECT id FROM password_history WHERE id_number = ? ORDER BY id DESC',
        [$idNumber]
    );
    if (count($rows) > 3) {
        $keep = array_map(static fn ($r) => (int) $r['id'], array_slice($rows, 0, 3));
        $placeholders = implode(',', array_fill(0, count($keep), '?'));
        $params = array_merge([$idNumber], $keep);
        nb_execute(
            'DELETE FROM password_history WHERE id_number = ? AND id NOT IN (' . $placeholders . ')',
            $params
        );
    }
}

function nb_password_reused(string $idNumber, string $plain): bool
{
    $rows = nb_fetch_all(
        'SELECT password_hash FROM password_history WHERE id_number = ? ORDER BY id DESC LIMIT 3',
        [$idNumber]
    );
    foreach ($rows as $row) {
        if (password_verify($plain, (string) $row['password_hash'])) {
            return true;
        }
    }
    return false;
}

function nb_password_changed_alert_and_log(array $user): bool
{
    $mail = nb_send_password_changed_alert($user);
    if ($mail['ok']) {
        nb_log('ALERT_EMAIL_SENT', [
            'username' => $user['username'],
            'user_id'  => $user['id_number'],
            'details'  => json_encode(['alert' => 'password_changed', 'transport' => $mail['transport']], JSON_UNESCAPED_SLASHES),
        ]);
        return true;
    }
    nb_log('ALERT_EMAIL_FAILED', [
        'username' => $user['username'],
        'user_id'  => $user['id_number'],
        'details'  => json_encode(['alert' => 'password_changed', 'error' => $mail['error'] ?? 'unknown'], JSON_UNESCAPED_SLASHES),
    ]);
    return false;
}