<?php
/**
 * Read-only dashboard queries. Every value is fetched with prepared
 * statements; escaping happens at the point of display (HTML) or in
 * dashboard.js with textContent (JSON refresh).
 */
declare(strict_types=1);

function nb_event_type_list(): array
{
    $required = [
        'REGISTERED', 'ACCOUNT_VERIFIED', 'LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGIN_BLOCKED',
        'OTP_SENT', 'OTP_FAILED', 'OTP_SEND_FAILED',
        'LOCKOUT_TIER_1', 'LOCKOUT_TIER_2', 'LOCKOUT_TIER_3',
        'IP_BLOCKED', 'ALERT_EMAIL_SENT', 'ALERT_EMAIL_FAILED',
        'RESET_REQUESTED', 'RESET_VERIFIED', 'PASSWORD_CHANGED', 'CAPTCHA_FAILED',
        'CSRF_REJECTED', 'ADMIN_VIEWED_DASHBOARD', 'ADMIN_ACCESS_DENIED',
        'LOGOUT', 'HONEYPOT_TRIGGERED',
    ];
    $rows = nb_fetch_all('SELECT DISTINCT event_type FROM activity_log ORDER BY event_type');
    $all = $required;
    foreach ($rows as $row) {
        $all[] = (string) $row['event_type'];
    }
    $all = array_values(array_unique($all));
    sort($all);
    return $all;
}

function nb_dashboard_summary(): array
{
    return [
        'logins_success' => (int) nb_scalar(
            "SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_SUCCESS' AND DATE(created_at) = CURDATE()"
        ),
        'logins_failed' => (int) nb_scalar(
            "SELECT COUNT(*) FROM activity_log WHERE event_type = 'LOGIN_FAILED' AND DATE(created_at) = CURDATE()"
        ),
        'accounts_locked' => (int) nb_scalar(
            'SELECT COUNT(*) FROM users WHERE locked_until IS NOT NULL AND locked_until > NOW()'
        ),
        'ips_blocked' => (int) nb_scalar(
            'SELECT COUNT(*) FROM ip_blocks WHERE blocked_until > NOW()'
        ),
        'otp_sent' => (int) nb_scalar(
            "SELECT COUNT(*) FROM activity_log WHERE event_type = 'OTP_SENT' AND DATE(created_at) = CURDATE()"
        ),
        'otp_failed' => (int) nb_scalar(
            "SELECT COUNT(*) FROM activity_log WHERE event_type = 'OTP_FAILED' AND DATE(created_at) = CURDATE()"
        ),
        'alerts_sent' => (int) nb_scalar(
            "SELECT COUNT(*) FROM activity_log WHERE event_type = 'ALERT_EMAIL_SENT' AND DATE(created_at) = CURDATE()"
        ),
    ];
}

/** Last 24 hourly buckets of LOGIN_FAILED, oldest first. */
function nb_failed_per_hour(): array
{
    $now = time();
    $start = strtotime(date('Y-m-d H:00:00', $now - (23 * 3600)));
    $rows = nb_fetch_all(
        "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS bucket, COUNT(*) AS total
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?
         GROUP BY bucket",
        [date('Y-m-d H:i:s', $start)]
    );
    $map = [];
    foreach ($rows as $row) {
        $map[(string) $row['bucket']] = (int) $row['total'];
    }
    $labels = [];
    $values = [];
    for ($i = 0; $i < 24; $i++) {
        $ts = $start + ($i * 3600);
        $key = date('Y-m-d H:00:00', $ts);
        $labels[] = date('g A', $ts);
        $values[] = $map[$key] ?? 0;
    }
    return ['labels' => $labels, 'values' => $values];
}

function nb_top_ips(int $limit = 5): array
{
    $rows = nb_fetch_all(
        "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
         FROM activity_log
         WHERE event_type = 'LOGIN_FAILED' AND created_at >= (NOW() - INTERVAL 24 HOUR)
         GROUP BY ip_address
         ORDER BY failures DESC, ip_address ASC
         LIMIT " . (int) $limit
    );
    if (!$rows) {
        return [];
    }
    $params = array_map(static fn ($r) => (string) $r['ip_address'], $rows);
    $placeholders = implode(',', array_fill(0, count($params), '?'));
    $blocks = nb_fetch_all(
        'SELECT ip_address, blocked_until FROM ip_blocks WHERE ip_address IN (' . $placeholders . ')',
        $params
    );
    $blocked = [];
    foreach ($blocks as $b) {
        $blocked[(string) $b['ip_address']] = !empty($b['blocked_until'])
            && (int) strtotime((string) $b['blocked_until']) > time();
    }
    foreach ($rows as &$row) {
        $row['failures'] = (int) $row['failures'];
        $row['usernames'] = (int) $row['usernames'];
        $row['blocked'] = $blocked[(string) $row['ip_address']] ?? false;
    }
    return $rows;
}

function nb_security_flags(int $limit = 20): array
{
    return nb_fetch_all(
        'SELECT id, pattern, severity, target, details, flag_date, created_at
         FROM security_flags ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit
    );
}

function nb_valid_date(string $value): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        return false;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $value));
    return checkdate($m, $d, $y);
}

/** Normalise the dashboard filter inputs. */
function nb_dashboard_filters(array $source): array
{
    $from = trim((string) ($source['date_from'] ?? ''));
    $to = trim((string) ($source['date_to'] ?? ''));
    if (!nb_valid_date($from)) {
        $from = '';
    }
    if (!nb_valid_date($to)) {
        $to = '';
    }
    if ($from !== '' && $to !== '' && $from > $to) {
        [$from, $to] = [$to, $from];
    }
    return [
        'date_from' => $from,
        'date_to' => $to,
        'event_type' => trim((string) ($source['event_type'] ?? '')),
        'username' => trim((string) ($source['username'] ?? '')),
        'ip' => trim((string) ($source['ip'] ?? '')),
    ];
}

/** Latest 50 events matching the filters. */
function nb_recent_events(array $filters): array
{
    $where = [];
    $params = [];
    if ($filters['date_from'] !== '') {
        $where[] = 'created_at >= ?';
        $params[] = $filters['date_from'] . ' 00:00:00';
    }
    if ($filters['date_to'] !== '') {
        $where[] = 'created_at <= ?';
        $params[] = $filters['date_to'] . ' 23:59:59';
    }
    if ($filters['event_type'] !== '') {
        $where[] = 'event_type = ?';
        $params[] = $filters['event_type'];
    }
    if ($filters['username'] !== '') {
        $where[] = 'username_typed LIKE ?';
        $params[] = '%' . $filters['username'] . '%';
    }
    if ($filters['ip'] !== '') {
        $where[] = 'ip_address LIKE ?';
        $params[] = '%' . $filters['ip'] . '%';
    }
    $sql = 'SELECT id, event_type, username_typed, user_id, ip_address, user_agent, details, created_at
            FROM activity_log';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY id DESC LIMIT 50';
    return nb_fetch_all($sql, $params);
}

function nb_flag_label(string $pattern): string
{
    return match ($pattern) {
        'IP_OVER_THRESHOLD' => 'IP over threshold',
        'ACCOUNT_TARGETED' => 'Account targeted',
        'OTP_GUESSING' => 'OTP guessing',
        'OFF_HOURS_LOGIN' => 'Off-hours log-in',
        default => $pattern,
    };
}