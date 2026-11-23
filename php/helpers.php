<?php
/**
 * Shared helpers: config access, escaping, URLs, flash, CSRF, request info.
 */
declare(strict_types=1);

function nb_config(string $path, $default = null)
{
    $node = $GLOBALS['NB_CONFIG'] ?? [];
    foreach (explode('.', $path) as $part) {
        if (is_array($node) && array_key_exists($part, $node)) {
            $node = $node[$part];
        } else {
            return $default;
        }
    }
    return $node;
}

/** Escape for HTML output. Every displayed value goes through this. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nb_base(): string
{
    return rtrim((string) nb_config('app.base_url', ''), '/');
}

function nb_url(string $path = ''): string
{
    return nb_base() . '/' . ltrim($path, '/');
}

function nb_redirect(string $path): void
{
    header('Location: ' . nb_url($path));
    exit;
}

function nb_now(): string
{
    return date('Y-m-d H:i:s');
}

function nb_client_ip(): string
{
    // Lab deployment is direct; do not trust X-Forwarded-For.
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function nb_user_agent(): string
{
    return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'), 0, 500);
}

function nb_is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

function nb_post(string $key, $default = '')
{
    return $_POST[$key] ?? $default;
}

function nb_get(string $key, $default = '')
{
    return $_GET[$key] ?? $default;
}

/* ---------------- Flash messages ---------------- */

function nb_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function nb_take_flashes(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

/* ---------------- Old input (re-fill forms) ---------------- */

function nb_remember_old(array $data): void
{
    unset($data['password'], $data['password_confirm'], $data['answer'], $data['answer_confirm']);
    $_SESSION['old'] = $data;
}

function nb_old(string $key, string $default = ''): string
{
    return (string) ($_SESSION['old'][$key] ?? $default);
}

function nb_clear_old(): void
{
    unset($_SESSION['old']);
}

/* ---------------- CSRF ---------------- */

function nb_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function nb_csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(nb_csrf_token()) . '">';
}

/**
 * Verify the token on every POST. On failure: log CSRF_REJECTED, send 400,
 * and stop. This is server-side; removing the field with browser tools fails.
 */
function nb_require_csrf(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    $ok = $sent !== '' && !empty($_SESSION['csrf_token'])
        && hash_equals((string) $_SESSION['csrf_token'], $sent);
    if (!$ok) {
        if (function_exists('nb_log')) {
            nb_log('CSRF_REJECTED', ['details' => 'Missing or invalid CSRF token']);
        }
        http_response_code(400);
        nb_render_error_page(400, 'Bad request', 'Your form session expired or the security token was missing. Please go back and try again.');
        exit;
    }
}

/* ---------------- Output helpers ---------------- */

function nb_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function nb_abort(int $code, string $title, string $message): void
{
    http_response_code($code);
    nb_render_error_page($code, $title, $message);
    exit;
}

function nb_render_error_page(int $code, string $title, string $message): void
{
    if (function_exists('nb_render_header')) {
        nb_render_header('error');
    }
    echo '<section class="error-card card">';
    echo '<p class="error-code">' . e((string) $code) . '</p>';
    echo '<h1>' . e($title) . '</h1>';
    echo '<p>' . e($message) . '</p>';
    echo '<p><a class="btn" href="' . e(nb_url('index.php')) . '">Back to home</a></p>';
    echo '</section>';
    if (function_exists('nb_render_footer')) {
        nb_render_footer();
    }
}

function nb_strlen(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/** Truncate a value for safe display in logs/dashboard. */
function nb_short($value, int $max = 200): string
{
    $value = (string) $value;
    return nb_strlen($value) > $max ? mb_substr($value, 0, $max) . '…' : $value;
}