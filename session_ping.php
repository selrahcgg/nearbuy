<?php
/**
 * Session keep-alive for the idle-timeout warning ("Stay signed in").
 *
 * The warning tells the user they will be logged out in 60 seconds. This endpoint is
 * what actually extends the server-side session: pressing the button POSTs here with
 * the CSRF token, the session's last_activity is refreshed, and JSON confirms it.
 *
 * Requires a signed-in session, POST and a valid CSRF token.
 */
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

if (!nb_is_logged_in()) {
    nb_json(['ok' => false, 'error' => 'not_signed_in'], 401);
}
if (!nb_is_post()) {
    nb_json(['ok' => false, 'error' => 'post_required'], 405);
}

$sent = (string) nb_post('csrf_token');
$valid = $sent !== ''
    && !empty($_SESSION['csrf_token'])
    && hash_equals((string) $_SESSION['csrf_token'], $sent);
if (!$valid) {
    nb_log('CSRF_REJECTED', ['details' => json_encode(['endpoint' => 'session_ping.php'], JSON_UNESCAPED_SLASHES)]);
    nb_json(['ok' => false, 'error' => 'csrf'], 400);
}

$_SESSION['last_activity'] = time();
nb_json([
    'ok' => true,
    'idle_seconds' => (int) (nb_seed()['idle_minutes'] * 60),
    'refreshed_at' => date('Y-m-d H:i:s'),
]);