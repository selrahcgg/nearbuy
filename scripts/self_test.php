<?php
/**
 * NearBuy self-test (CLI).
 *
 *   php scripts/self_test.php
 *
 * Reproducible verification of: the seeded configuration, the validation boundaries,
 * the database shape, the OTP rules, the password history, the lockout tiers, the IP
 * threshold and the documentation-vs-code error messages. It is CLI-only, so it is not
 * reachable from a browser.
 *
 * It runs against the configured database and adds rows to the activity log, the OTP
 * tables and the lockout counters. Restore the demo data afterwards by reloading
 * sql/schema.sql and sql/seed.sql.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Page Not Found\n";
    exit(1);
}

require __DIR__ . '/../php/bootstrap.php';

// A test run must never send real e-mail.
$GLOBALS['NB_CONFIG']['mail']['transport'] = 'spool';

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS  $label\n";
    } else {
        $fail++;
        echo "FAIL  $label" . ($detail !== '' ? "  ($detail)" : '') . "\n";
    }
}

$seed = nb_seed();
$pmin = (int) $seed['password_min'];
$umin = (int) $seed['username_min'];
$umax = (int) $seed['username_max'];
$nmax = (int) $seed['name_max'];

echo "== Seeded configuration (D1={$seed['d1']}, D2={$seed['d2']}) ==\n";
$expected = [
    'd1' => 5, 'd2' => 6,
    'username_min' => 8, 'username_max' => 17,
    'password_min' => 10, 'password_max' => 64, 'name_max' => 26,
    'forgot_after' => 3,
    'lock_tier1' => 20, 'lock_tier2' => 40, 'lock_tier3' => 80,
    'otp_minutes' => 3, 'idle_minutes' => 5,
    'ip_threshold' => 14, 'ip_window_minutes' => 10, 'ip_block_minutes' => 10,
    'question_a' => 7, 'question_b' => 2, 'question_c' => 4,
];
foreach ($expected as $k => $v) {
    $got = $seed[$k] ?? null;
    check("seed.$k = $v", (string) $got === (string) $v, 'got ' . var_export($got, true));
}

echo "\n== Validation boundaries ==\n";
check('password below minimum rejected', nb_validate_password(str_repeat('a', $pmin - 4) . 'A1!') === "Password must be at least $pmin characters.");
check('password at minimum accepted', nb_validate_password(str_repeat('a', $pmin - 3) . 'A1!') === null);
check('username below minimum rejected', nb_validate_username(str_repeat('a', $umin - 1)) === "Username must be at least $umin characters.");
check('username at minimum accepted', nb_validate_username(str_repeat('a', $umin)) === null);
check('username above maximum rejected', nb_validate_username(str_repeat('a', $umax + 1)) === "Username must not exceed $umax characters.");
check('name above maximum rejected', nb_validate_name('A' . substr(str_repeat('bcdefghij', 3), 0, $nmax), 'First Name') === "First Name must not exceed $nmax characters.");
check('all-caps name rejected', nb_validate_name('JUAN', 'First Name') === 'Do not use all capital letters.');
check('digits in name rejected', nb_validate_name('Juan2', 'First Name') === 'Numbers are not allowed in First Name.');
check('bad TIN rejected', nb_validate_tin('12-34') === 'TIN must follow the format 000-000-000-000.');
check('good TIN accepted (both formats)', nb_validate_tin('123-456-789-000') === null && nb_validate_tin('123456789000') === null);
check('bad mobile rejected', nb_validate_mobile('0917') === 'Mobile Number must be 11 digits and start with 09.');
check('good mobile accepted (both formats)', nb_validate_mobile('09171234567') === null && nb_validate_mobile('0917-123-4567') === null);
check('weak password refused', nb_password_score('password')['label'] === 'Weak');

echo "\n== Database shape ==\n";
$required = ['users', 'auth_answers', 'otps', 'activity_log', 'security_flags', 'password_history', 'ip_blocks'];
foreach ($required as $t) {
    check("required table $t exists", (int) nb_scalar('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', [$t]) === 1);
}
check('supporting table otp_sends exists', (int) nb_scalar('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?', ['otp_sends']) === 1);
check('append-only trigger on activity_log exists', (int) nb_scalar("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND trigger_name = 'activity_log_no_delete'") === 1);
check('at least 3 user records', (int) nb_scalar('SELECT COUNT(*) FROM users') >= 3);
check('at least 9 security answers', (int) nb_scalar('SELECT COUNT(*) FROM auth_answers') >= 9);
check('at least 5 activity records', (int) nb_scalar('SELECT COUNT(*) FROM activity_log') >= 5);
check('an administrator account exists', (int) nb_scalar("SELECT COUNT(*) FROM users WHERE role = 'admin'") >= 1);
$qids = array_map(static fn ($r) => (int) $r['question_id'], nb_fetch_all('SELECT DISTINCT question_id FROM auth_answers ORDER BY question_id'));
check('seeded questions are Q2, Q4, Q7', $qids === [2, 4, 7], 'got ' . implode(',', $qids));

echo "\n== OTP rules ==\n";
$testUser = 'self.test.' . bin2hex(random_bytes(3));
$created = nb_otp_create($testUser, null, 'login', 'selftest@nearbuy.test', false);
check('OTP created', !empty($created['ok']));
check('code is stored hashed, not in clear', (int) nb_scalar('SELECT COUNT(*) FROM otps WHERE username = ? AND LENGTH(code_hash) > 30', [$testUser]) === 1);
check('resend blocked during the 60 s cooldown', empty(nb_otp_send_state($testUser, 'login')['can_resend']));
$wrong = nb_otp_verify($testUser, 'login', '000000');
check('wrong code rejected with attempts left', empty($wrong['ok']) && str_contains((string) $wrong['message'], 'attempt'));
nb_otp_verify($testUser, 'login', '111111');
$third = nb_otp_verify($testUser, 'login', '222222');
check('three wrong codes cancel the OTP', empty($third['ok']) && str_contains((string) $third['message'], 'cancelled'));
check('cancelled flag set in the database', (int) nb_scalar('SELECT cancelled FROM otps WHERE username = ? ORDER BY id DESC LIMIT 1', [$testUser]) === 1);
nb_execute('UPDATE otps SET cancelled = 0, attempts = 0, expires_at = ? WHERE username = ?', [date('Y-m-d H:i:s', time() - 30), $testUser]);
$expired = nb_otp_verify($testUser, 'login', '000000');
check('expired code rejected', ($expired['reason'] ?? '') === 'expired');
nb_execute('DELETE FROM otps WHERE username = ?', [$testUser]);
nb_execute('DELETE FROM otp_sends WHERE username = ?', [$testUser]);
check('test OTP rows removed', (int) nb_scalar('SELECT COUNT(*) FROM otps WHERE username = ?', [$testUser]) === 0);

echo "\n== Password history (last 3) ==\n";
$idNumber = '2023-0147';
$marker = 'SelfTest#' . bin2hex(random_bytes(3)) . 'Aa1';
nb_password_history_record($idNumber, password_hash($marker, PASSWORD_DEFAULT));
check('a recent password is refused for reuse', nb_password_reused($idNumber, $marker) === true);
check('an unused password is allowed', nb_password_reused($idNumber, 'FreshPass#2026Aa1') === false);

echo "\n== Lockout tiers ==\n";
$user = nb_user_by_username('jdelacruz');
if ($user === null) {
    check('demo account jdelacruz exists', false);
} else {
    nb_execute('UPDATE users SET failed_logins = 0, lockout_tier = 0, locked_until = NULL WHERE id_number = ?', [$user['id_number']]);
    $r = ['tier' => 0, 'seconds' => 0];
    for ($i = 0; $i < 3; $i++) {
        $r = nb_note_login_failure(nb_user_by_username('jdelacruz'), 'jdelacruz', 'login');
    }
    check("3 failures -> tier 1, {$seed['lock_tier1']} s", (int) $r['tier'] === 1 && (int) $r['seconds'] === (int) $seed['lock_tier1']);
    for ($i = 0; $i < 3; $i++) {
        $r = nb_note_login_failure(nb_user_by_username('jdelacruz'), 'jdelacruz', 'login');
    }
    check("6 failures -> tier 2, {$seed['lock_tier2']} s", (int) $r['tier'] === 2 && (int) $r['seconds'] === (int) $seed['lock_tier2']);
    for ($i = 0; $i < 3; $i++) {
        $r = nb_note_login_failure(nb_user_by_username('jdelacruz'), 'jdelacruz', 'login');
    }
    check("9 failures -> tier 3, {$seed['lock_tier3']} s", (int) $r['tier'] === 3 && (int) $r['seconds'] === (int) $seed['lock_tier3']);
    nb_reset_login_counters(nb_user_by_username('jdelacruz'));
    check('lockout counters reset for the demo', (int) nb_scalar('SELECT failed_logins FROM users WHERE id_number = ?', [$user['id_number']]) === 0);
}

echo "\n== IP threshold ==\n";
// In CLI the client IP is 0.0.0.0, so this never blocks the 127.0.0.1 the demo uses.
for ($i = 0; $i < (int) $seed['ip_threshold']; $i++) {
    nb_log('LOGIN_FAILED', ['username' => 'self-test', 'ip' => '0.0.0.0', 'details' => '{"phase":"self-test"}']);
}
$blocked = nb_register_ip_failure();
check("IP blocked at {$seed['ip_threshold']} failures in the window", !empty($blocked['blocked']));
check('blocked IP is recorded in ip_blocks', (int) nb_scalar("SELECT COUNT(*) FROM ip_blocks WHERE ip_address = '0.0.0.0'") === 1);
nb_execute("DELETE FROM ip_blocks WHERE ip_address = '0.0.0.0'");
check('self-test block removed', (int) nb_scalar("SELECT COUNT(*) FROM ip_blocks WHERE ip_address = '0.0.0.0'") === 0);

echo "\n== Documentation matches the code ==\n";
$doc = @file_get_contents(NB_ROOT . '/docs/06-error-message-mapping.md');
foreach ([
    "Password must be at least $pmin characters.",
    "Username must be at least $umin characters.",
    "Username must not exceed $umax characters.",
    "First Name must not exceed $nmax characters.",
] as $msg) {
    check('docs/06 documents: ' . $msg, is_string($doc) && str_contains($doc, $msg));
}

echo "\n----------------------------------------\n";
printf("Self-test: %d passed, %d failed\n", $pass, $fail);
exit($fail === 0 ? 0 : 1);
