<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

if (!nb_is_logged_in()) {
    nb_redirect('index.php');
}
if (!nb_is_post()) {
    // Log-out is a state change, so it is POST-only. A plain link cannot log you out.
    nb_redirect('index.php');
}
nb_require_csrf();

$username = (string) ($_SESSION['username'] ?? '');
$userId = (string) ($_SESSION['user_id'] ?? '');
nb_log('LOGOUT', [
    'username' => $username,
    'user_id' => $userId,
    'details' => 'Session destroyed by the user.',
]);

nb_destroy_session();
session_start();
$_SESSION['notice'] = 'You have been logged out.';
nb_redirect('index.php');