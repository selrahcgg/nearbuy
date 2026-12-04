<?php
/**
 * Page shell: prospect name above the header, upper-right header links,
 * footer copyright, flash messages. No inline CSS or JavaScript.
 */
declare(strict_types=1);

function nb_render_header(string $page = '', array $opts = []): void
{
    $system = (string) nb_config('app.system_name', 'NearBuy');
    $owner  = (string) nb_config('app.owner_name', 'NearBuy');
    $logged = nb_is_logged_in();
    $title  = $opts['title'] ?? null;
    $seed   = nb_seed();
    $idleSeconds = $seed['idle_minutes'] * 60;
    $warnSeconds = 60;

    $links = ['home'];
    if ($logged) {
        $links = ['home', 'logout'];
    } elseif ($page === 'login') {
        $links = ['home', 'register'];
    } elseif ($page === 'register') {
        $links = ['home', 'login'];
    } else {
        $links = ['home', 'register', 'login'];
    }

    $pageTitle = $title !== null ? $title . ' · ' . $system : $system . ' — Secure Registration and Monitoring';
    ?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body data-page="<?= e($page) ?>" data-idle-seconds="<?= (int) $idleSeconds ?>"
      data-warn-seconds="<?= (int) $warnSeconds ?>"
      data-ping-url="<?= e(nb_url('session_ping.php')) ?>">
<div class="brandbar"><?= e($system) ?></div>
<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?= e(nb_url('index.php')) ?>">
            <span class="brand-mark">NB</span>
            <span class="brand-text"><?= e($system) ?></span>
        </a>
        <nav class="header-nav" aria-label="Main navigation">
            <?php if (in_array('home', $links, true)): ?>
                <a href="<?= e(nb_url('index.php')) ?>">Home</a>
            <?php endif; ?>
            <?php if (in_array('register', $links, true)): ?>
                <a href="<?= e(nb_url('register.php')) ?>">Register</a>
            <?php endif; ?>
            <?php if (in_array('login', $links, true)): ?>
                <a href="<?= e(nb_url('login.php')) ?>">Log-in</a>
            <?php endif; ?>
            <?php if (in_array('logout', $links, true)): ?>
                <form method="post" action="<?= e(nb_url('logout.php')) ?>" class="logout-form">
                    <?= nb_csrf_field() ?>
                    <button type="submit" class="link-button">Log-out</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>
<?php
    if ($logged) {
        $user = nb_current_user();
        $roleLabel = ($user['role'] ?? '') === 'admin' ? 'Administrator' : 'Member';
        echo '<div class="userbar"><div class="wrap">Signed in as <strong>' . e($_SESSION['username'] ?? '')
            . '</strong> <span class="pill">' . e($roleLabel) . '</span>';
        echo ' <a href="' . e(nb_url('profile.php')) . '">My account</a>';
        if (($user['role'] ?? '') === 'admin') {
            echo ' <a href="' . e(nb_url('dashboard.php')) . '">Monitoring dashboard</a>';
        }
        echo '</div></div>';
        echo '<form id="idle-logout-form" method="post" action="' . e(nb_url('logout.php')) . '" hidden>'
            . nb_csrf_field() . '</form>';
        echo '<div id="idle-warning" class="idle-warning" role="alertdialog" aria-live="assertive" hidden>'
            . '<p>You will be logged out in <strong id="idle-count">60</strong> seconds because you have been inactive.</p>'
            . '<button type="button" class="btn btn-small" id="idle-stay">Stay signed in</button>'
            . '</div>';
    }

    $notices = [];
    if (!empty($_SESSION['notice'])) {
        $notices[] = ['type' => 'info', 'message' => (string) $_SESSION['notice']];
        unset($_SESSION['notice']);
    }
    $notices = array_merge($notices, nb_take_flashes());
    if ($notices) {
        echo '<div class="flash-stack">';
        foreach ($notices as $f) {
            $type = in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info';
            echo '<div class="flash flash--' . e($type) . '" role="status">' . e($f['message']) . '</div>';
        }
        echo '</div>';
    }
    echo '<main class="wrap page">';
}

function nb_render_footer(array $opts = []): void
{
    $owner = (string) nb_config('app.owner_name', 'NearBuy');
    $year  = date('Y');
    echo '</main>';
    echo '<footer class="site-footer"><div class="wrap">';
    echo '<p>&copy; ' . e($year . ' ' . $owner) . '. All rights reserved.</p>';
    echo '<p class="footer-links"><a href="' . e(nb_url('privacy.php')) . '">Privacy Notice</a>'
        . '<span aria-hidden="true"> · </span><a href="' . e(nb_url('index.php')) . '">Home</a></p>';
    echo '</div></footer>';
    $scripts = $opts['scripts'] ?? ['main.js'];
    foreach ($scripts as $script) {
        echo '<script src="' . e(nb_url('js/' . $script)) . '"></script>';
    }
    echo '</body></html>';
}