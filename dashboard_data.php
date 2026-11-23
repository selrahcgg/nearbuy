<?php
/**
 * Read-only JSON feed for the dashboard's 60-second auto-refresh.
 *
 * NB_NO_ACTIVITY_UPDATE tells the session layer NOT to treat this background
 * poll as user activity. The idle timeout still runs: a dashboard left open on
 * an inactive workstation will time out, and the next poll answers 403.
 */
declare(strict_types=1);
define('NB_NO_ACTIVITY_UPDATE', true);
require __DIR__ . '/php/bootstrap.php';

$user = nb_is_logged_in() ? nb_current_user() : null;
if ($user === null || ($user['role'] ?? '') !== 'admin') {
    nb_log('ADMIN_ACCESS_DENIED', [
        'username' => $user['username'] ?? ($_SESSION['username'] ?? null),
        'user_id' => $user['id_number'] ?? ($_SESSION['user_id'] ?? null),
        'details' => json_encode([
            'endpoint' => 'dashboard_data.php',
            'reason' => $user === null ? 'not_logged_in' : 'not_admin',
        ], JSON_UNESCAPED_SLASHES),
    ]);
    nb_json(['ok' => false, 'error' => 'Access denied'], 403);
}

$filters = nb_dashboard_filters($_GET);
nb_json([
    'ok' => true,
    'generated_at' => date('Y-m-d H:i:s'),
    'generated_label' => date('g:i:s A'),
    'summary' => nb_dashboard_summary(),
    'chart' => nb_failed_per_hour(),
    'top_ips' => nb_top_ips(5),
    'flags' => nb_security_flags(20),
    'events' => nb_recent_events($filters),
]);