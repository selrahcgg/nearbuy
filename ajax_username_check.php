<?php
/**
 * Username availability helper for the registration form.
 *
 * This only improves the experience; the registration handler repeats the same
 * uniqueness check on the server, so disabling JavaScript cannot bypass it.
 * The answer never says anything about an account beyond the username itself,
 * and the query uses a prepared statement.
 */
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
    nb_json(['available' => false, 'valid' => false, 'message' => 'Unsupported request.'], 405);
}

$username = trim((string) nb_get('username', ''));

$validationError = nb_validate_username($username);
if ($validationError !== null) {
    nb_json(['available' => false, 'valid' => false, 'message' => $validationError]);
}

$taken = (int) nb_scalar('SELECT COUNT(*) FROM users WHERE username = ?', [$username]);
$available = $taken === 0;

nb_json([
    'available' => $available,
    'valid' => true,
    'message' => $available ? 'Username is available.' : 'This username is already taken.',
]);
