<?php
/**
 * Session hardening, security headers, error handling and access guards.
 */
declare(strict_types=1);

/* ---------------- Error handling (protection 10) ---------------- */

function nb_install_error_handling(): void
{
    $debug = (bool) nb_config('app.debug', false);
    ini_set('display_errors', $debug ? '1' : '0');
    ini_set('log_errors', '1');
    ini_set('error_log', (string) nb_config('logs.php_error', sys_get_temp_dir() . '/nearbuy-php.log'));
    error_reporting(E_ALL);

    set_exception_handler(function (Throwable $e) use ($debug): void {
        nb_write_app_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage()
            . ' in ' . $e->getFile() . ':' . $e->getLine());
        if (!headers_sent()) {
            http_response_code(500);
        }
        if ($debug) {
            echo '<pre>' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
            return;
        }
        // Users never see PHP or SQL errors.
        nb_render_error_page(500, 'Something went wrong',
            'The server could not complete your request. The details were written to the error log.');
    });

    register_shutdown_function(function (): void {
        $err = error_get_last();
        if ($err !== null && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            nb_write_app_log('Fatal: ' . $err['message'] . ' in ' . $err['file'] . ':' . $err['line']);
        }
    });
}

/* ---------------- Security headers (protection 12) ---------------- */

function nb_send_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('X-XSS-Protection: 0');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    // Protected pages must not reappear from the browser cache after log-out.
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

/* ---------------- Session ---------------- */

function nb_start_session(): void
{
    if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('NEARBUYSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Idle timeout (seeded). Enforced on the server for every request.
    $seed = nb_seed();
    if (!empty($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
        $idleSeconds = $seed['idle_minutes'] * 60;
        if ((time() - (int) $_SESSION['last_activity']) > $idleSeconds) {
            $wasUser = $_SESSION['username'] ?? null;
            $wasId = $_SESSION['user_id'] ?? null;
            nb_log('SESSION_TIMEOUT', [
                'username' => $wasUser,
                'user_id'  => $wasId,
                'details'  => 'Idle timeout after ' . $seed['idle_minutes'] . ' minutes',
            ]);
            nb_destroy_session();
            session_start();
            $_SESSION['notice'] = 'You were logged out after ' . $seed['idle_minutes']
                . ' minutes of inactivity.';
        }
    }
    $_SESSION['last_activity'] = defined('NB_NO_ACTIVITY_UPDATE')
        ? ($_SESSION['last_activity'] ?? time())
        : time();
}

function nb_destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/* ---------------- Authentication state ---------------- */

function nb_is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function nb_current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    if (!nb_is_logged_in()) {
        $user = null;
        return null;
    }
    $user = nb_fetch('SELECT * FROM users WHERE id_number = ?', [$_SESSION['user_id']]);
    return $user;
}

function nb_session_login(array $user): void
{
    session_regenerate_id(true); // protection 6
    $_SESSION['user_id']        = $user['id_number'];
    $_SESSION['username']       = $user['username'];
    $_SESSION['role']           = $user['role'];
    $_SESSION['logged_in_at']   = time();
    $_SESSION['last_activity']  = time();
    $_SESSION['csrf_token']     = bin2hex(random_bytes(32));
    unset($_SESSION['pending_login'], $_SESSION['pending_reset'], $_SESSION['reset_verified']);
}

function nb_session_logout(): void
{
    nb_destroy_session();
}

function nb_require_login(): void
{
    if (!nb_is_logged_in()) {
        nb_flash('error', 'Please log in to continue.');
        nb_redirect('login.php');
    }
    $user = nb_current_user();
    if ($user === null || (int) $user['is_verified'] !== 1) {
        nb_session_logout();
        nb_flash('error', 'Your session is no longer valid. Please log in again.');
        nb_redirect('login.php');
    }
}

function nb_require_admin(): void
{
    nb_require_login();
    $user = nb_current_user();
    if (($user['role'] ?? '') !== 'admin') {
        nb_log('ADMIN_ACCESS_DENIED', [
            'username' => $_SESSION['username'] ?? null,
            'user_id'  => $_SESSION['user_id'] ?? null,
            'details'  => 'Attempted URL: ' . substr((string) ($_SERVER['REQUEST_URI'] ?? ''), 0, 200),
        ]);
        nb_abort(403, 'Access denied', 'Only an administrator may open this page.');
    }
}