<?php
/**
 * NearBuy monitoring script  (section 14 of the handout)
 *
 *   php scripts/monitor.php
 *
 * It is a command-line tool. Opened from a browser it answers "Page Not Found";
 * the .htaccess also blocks the scripts/ folder, so it is unreachable either way.
 *
 * It reads the LAST 24 HOURS of the activity log and looks for four patterns:
 *   1. IP over threshold  — one IP with >= seeded IP-block threshold failures
 *   2. Account targeted   — one username attacked from >= 3 different IPs
 *   3. OTP guessing       — >= 5 OTP_FAILED for one account inside 10 minutes
 *   4. Off-hours log-in   — a LOGIN_SUCCESS between 12:00 AM and 5:00 AM (PHT)
 *
 * Each finding is written to security_flags with no duplicate for the same
 * pattern + target + day, and a summary is printed to the console.
 *
 * Scheduling it every 15 minutes (Design Decisions): Windows Task Scheduler,
 *   schtasks /create /tn "NearBuy Monitor" /sc minute /mo 15 ^
 *            /tr "C:\xampp\php\php.exe C:\xampp\htdocs\nearbuy\scripts\monitor.php"
 * or, on Linux, a cron entry:
 *   *&#47;15 * * * * /usr/bin/php /path/to/nearbuy/scripts/monitor.php >> /var/log/nearbuy-monitor.log 2>&1
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Page Not Found\n";
    exit(1);
}

require __DIR__ . '/../php/bootstrap.php';

$seed = nb_seed();
$since = date('Y-m-d H:i:s', time() - (24 * 60 * 60));
$today = date('Y-m-d');
$now = date('Y-m-d H:i:s');

$ipThreshold = (int) $seed['ip_threshold'];
$otpWindowSeconds = 10 * 60;
$otpWindowCount = 5;
$targetedIps = 3;

$newFlags = [];
$alreadyFlagged = 0;

/**
 * Write one finding, ignoring a finding with the same pattern + target + day.
 * Returns true only when a brand-new row was created.
 */
function nb_monitor_flag(string $pattern, string $severity, string $target, string $details): bool
{
    $stmt = nb_db()->prepare(
        'INSERT INTO security_flags (pattern, severity, target, details, flag_date, created_at)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE id = id'
    );
    $stmt->execute([
        $pattern,
        $severity,
        substr($target, 0, 150),
        substr($details, 0, 500),
        date('Y-m-d'),
        date('Y-m-d H:i:s'),
    ]);
    return $stmt->rowCount() === 1;
}

/** Record one candidate finding and tally new vs already-flagged. */
function nb_monitor_record(string $pattern, string $severity, string $target, string $details): void
{
    global $newFlags, $alreadyFlagged;
    if (nb_monitor_flag($pattern, $severity, $target, $details)) {
        $newFlags[] = [$severity, $pattern, $target, $details];
    } else {
        $alreadyFlagged++;
    }
}

/* How many events we actually scanned. */
$scanned = (int) nb_scalar(
    'SELECT COUNT(*) FROM activity_log WHERE created_at >= ?',
    [$since]
);

/* ---------------------------------------------------------------------
 * Pattern 1 — IP over threshold (HIGH)
 * One IP with failures at or above the seeded threshold, any usernames.
 * ------------------------------------------------------------------- */
$ipRows = nb_fetch_all(
    "SELECT ip_address, COUNT(*) AS failures, COUNT(DISTINCT username_typed) AS usernames
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED' AND created_at >= ?
     GROUP BY ip_address
     HAVING failures >= ?
     ORDER BY failures DESC, ip_address ASC",
    [$since, $ipThreshold]
);
foreach ($ipRows as $row) {
    $failures = (int) $row['failures'];
    $usernames = (int) $row['usernames'];
    nb_monitor_record(
        'IP_OVER_THRESHOLD',
        'HIGH',
        (string) $row['ip_address'],
        $failures . ' failures, ' . $usernames . ' username(s)'
    );
}

/* ---------------------------------------------------------------------
 * Pattern 2 — Account targeted (MED)
 * One username with failures from three or more different IP addresses.
 * ------------------------------------------------------------------- */
$targetRows = nb_fetch_all(
    "SELECT username_typed, COUNT(DISTINCT ip_address) AS ips, COUNT(*) AS failures
     FROM activity_log
     WHERE event_type = 'LOGIN_FAILED'
       AND username_typed IS NOT NULL AND username_typed <> ''
       AND created_at >= ?
     GROUP BY username_typed
     HAVING ips >= ?
     ORDER BY ips DESC, failures DESC",
    [$since, $targetedIps]
);
foreach ($targetRows as $row) {
    nb_monitor_record(
        'ACCOUNT_TARGETED',
        'MED',
        (string) $row['username_typed'],
        'failures from ' . (int) $row['ips'] . ' IPs (' . (int) $row['failures'] . ' total)'
    );
}

/* ---------------------------------------------------------------------
 * Pattern 3 — OTP guessing (MED)
 * Five or more OTP_FAILED for one account inside a 10-minute window.
 * The times are grouped in PHP so the moving window is exact.
 * ------------------------------------------------------------------- */
$otpRows = nb_fetch_all(
    "SELECT username_typed, created_at
     FROM activity_log
     WHERE event_type = 'OTP_FAILED'
       AND username_typed IS NOT NULL AND username_typed <> ''
       AND created_at >= ?
     ORDER BY username_typed ASC, created_at ASC",
    [$since]
);
$otpTimes = [];
foreach ($otpRows as $row) {
    $otpTimes[(string) $row['username_typed']][] = (int) strtotime((string) $row['created_at']);
}
foreach ($otpTimes as $username => $times) {
    sort($times);
    $count = count($times);
    for ($i = 0; ($i + $otpWindowCount - 1) < $count; $i++) {
        if (($times[$i + $otpWindowCount - 1] - $times[$i]) <= $otpWindowSeconds) {
            nb_monitor_record(
                'OTP_GUESSING',
                'MED',
                (string) $username,
                $otpWindowCount . ' wrong OTPs in 10 min'
            );
            break; // one flag per account per day
        }
    }
}

/* ---------------------------------------------------------------------
 * Pattern 4 — Off-hours log-in (LOW)
 * A successful log-in between 12:00 AM and 5:00 AM, Philippine time.
 * ------------------------------------------------------------------- */
$offHoursRows = nb_fetch_all(
    "SELECT username_typed, created_at
     FROM activity_log
     WHERE event_type = 'LOGIN_SUCCESS'
       AND created_at >= ?
       AND HOUR(created_at) < 5
     ORDER BY created_at ASC",
    [$since]
);
foreach ($offHoursRows as $row) {
    $username = trim((string) ($row['username_typed'] ?? ''));
    if ($username === '') {
        $username = 'unknown';
    }
    nb_monitor_record(
        'OFF_HOURS_LOGIN',
        'LOW',
        $username,
        'successful log-in at ' . date('g:i A', (int) strtotime((string) $row['created_at'])) . ' PHT'
    );
}

/* ---------------------------------------------------------------------
 * Console summary (shape follows the handout example).
 * ------------------------------------------------------------------- */
$severityTag = static fn (string $severity): string => '[' . str_pad($severity, 4) . ']';
$patternLabel = static fn (string $pattern): string => match ($pattern) {
    'IP_OVER_THRESHOLD' => 'IP over threshold',
    'ACCOUNT_TARGETED' => 'Account targeted',
    'OTP_GUESSING' => 'OTP guessing',
    'OFF_HOURS_LOGIN' => 'Off-hours log-in',
    default => $pattern,
};

echo 'IT 107 Monitoring Report  -  ' . date('Y-m-d H:i') . " PHT\n";
echo 'Scanned: ' . number_format($scanned) . " events (last 24 hours)\n";

if ($newFlags === [] && $alreadyFlagged === 0) {
    echo "No attack patterns detected in the last 24 hours.\n";
} else {
    // Print every finding for today (newly written plus any already on file).
    $allToday = nb_fetch_all(
        "SELECT pattern, severity, target, details
         FROM security_flags
         WHERE flag_date = ?
         ORDER BY FIELD(severity, 'HIGH', 'MED', 'LOW'), pattern, target",
        [$today]
    );
    foreach ($allToday as $flag) {
        printf(
            "%-7s %-19s %-16s %s\n",
            $severityTag((string) $flag['severity']),
            $patternLabel((string) $flag['pattern']),
            (string) $flag['target'],
            (string) $flag['details']
        );
    }
}

echo 'Seed: D1=' . $seed['d1'] . ' D2=' . $seed['d2']
    . ' | IP threshold=' . $ipThreshold
    . ' | lock ' . $seed['lock_tier1'] . '/' . $seed['lock_tier2'] . '/' . $seed['lock_tier3'] . "s\n";
echo 'New flags written: ' . count($newFlags) . "      Already flagged today: " . $alreadyFlagged . "\n";

exit(0);
