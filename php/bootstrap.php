<?php
/**
 * Resolve the configuration file and load every library in dependency order.
 *
 * Precedence:
 *   1. NEARBUY_CONFIG environment variable
 *   2. C:/xampp/nearbuy-private/config.php   (outside the web root — the real one)
 *   3. <project>/config/config.php           (portable fallback, git-ignored)
 */
declare(strict_types=1);

if (!defined('NB_ROOT')) {
    define('NB_ROOT', dirname(__DIR__));
}

$nbCandidates = [];
$nbEnv = getenv('NEARBUY_CONFIG');
if (is_string($nbEnv) && $nbEnv !== '') {
    $nbCandidates[] = $nbEnv;
}
$nbCandidates[] = 'C:/xampp/nearbuy-private/config.php';
$nbCandidates[] = NB_ROOT . '/config/config.php';

$nbConfigFile = null;
foreach ($nbCandidates as $nbCandidate) {
    if (is_file($nbCandidate)) {
        $nbConfigFile = $nbCandidate;
        break;
    }
}
if ($nbConfigFile === null) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo "NearBuy is not configured.\n\nCopy config/config.sample.php to C:/xampp/nearbuy-private/config.php\nand fill in the database, mail and encryption values.\n";
    exit;
}

$GLOBALS['NB_CONFIG'] = require $nbConfigFile;
$GLOBALS['NB_CONFIG_FILE'] = $nbConfigFile;

date_default_timezone_set((string) (($GLOBALS['NB_CONFIG']['app']['timezone'] ?? 'Asia/Manila')));

require_once NB_ROOT . '/php/helpers.php';
require_once NB_ROOT . '/php/seed.php';
require_once NB_ROOT . '/php/db.php';
require_once NB_ROOT . '/php/crypto.php';
require_once NB_ROOT . '/php/logger.php';
require_once NB_ROOT . '/php/security.php';
require_once NB_ROOT . '/php/layout.php';
require_once NB_ROOT . '/php/validation.php';
require_once NB_ROOT . '/php/form.php';
require_once NB_ROOT . '/php/mailer.php';
require_once NB_ROOT . '/php/otp.php';
require_once NB_ROOT . '/php/captcha.php';
require_once NB_ROOT . '/php/users.php';
require_once NB_ROOT . '/php/monitoring.php';

nb_install_error_handling();
nb_send_security_headers();
if (PHP_SAPI !== 'cli') {
    nb_start_session();
}