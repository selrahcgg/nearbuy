<?php
/**
 * Activity log + application error log.
 *
 * The activity_log table is append-only; database triggers refuse UPDATE/DELETE,
 * so nothing in the application can edit or erase evidence.
 */
declare(strict_types=1);

function nb_write_app_log(string $message): void
{
    $file = (string) nb_config('logs.app', sys_get_temp_dir() . '/nearbuy-app.log');
    @file_put_contents($file, '[' . nb_now() . '] ' . $message . PHP_EOL, FILE_APPEND);
}

/**
 * Record one security event.
 *
 * Options: username, user_id, details (string|array), ip.
 */
function nb_log(string $eventType, array $options = []): void
{
    try {
        $details = $options['details'] ?? null;
        if (is_array($details)) {
            $details = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $stmt = nb_db()->prepare(
            'INSERT INTO activity_log
                (event_type, username_typed, user_id, ip_address, user_agent, details, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            substr($eventType, 0, 40),
            isset($options['username']) ? substr((string) $options['username'], 0, 150) : null,
            $options['user_id'] ?? ($_SESSION['user_id'] ?? null),
            substr((string) ($options['ip'] ?? nb_client_ip()), 0, 45),
            nb_user_agent(),
            $details === null ? null : (string) $details,
            nb_now(),
        ]);
    } catch (Throwable $e) {
        nb_write_app_log('activity log insert failed: ' . $e->getMessage());
    }
}