<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

if (nb_is_logged_in()) {
    nb_redirect('profile.php');
}

$seed = nb_seed();
$errors = [];
$username = '';
$ipSeconds = nb_ip_block_seconds();
$lockSeconds = 0;
$lockUser = null;
$showForgot = (int) ($_SESSION['login_failures'] ?? 0) >= $seed['forgot_after'];

// The dashboard's auto-refresh stops extending the session; when it finally
// answers 403 the browser lands here so the reason is explained.
if (nb_get('timeout') !== '') {
    nb_flash('info', 'Your session ended after ' . (int) $seed['idle_minutes']
        . ' minutes of inactivity. Please log in again.');
}

if (nb_is_post()) {
    nb_require_csrf();

    $username = trim((string) nb_post('username'));
    $password = (string) nb_post('password');

    if ($ipSeconds > 0) {
        // The block is enforced here, not by disabling the form with JavaScript.
        $errors['form'] = 'Too many failed attempts from your network. This IP is blocked for '
            . $ipSeconds . ' more seconds.';
    } elseif (!nb_captcha_verify((string) nb_post('captcha'), 'login')) {
        // Your call: a bad CAPTCHA is logged but does not count as a failed log-in.
        $errors['captcha'] = 'The CAPTCHA code is incorrect. Please try the new code.';
    } else {
        if ($username === '') {
            $errors['username'] = 'Username is required.';
        }
        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }

        if (!nb_has_errors($errors)) {
            $user = nb_user_by_username($username);
            $lockSeconds = nb_account_lock_seconds($user);
            $lockUser = $user;

            if ($lockSeconds > 0) {
                $showForgot = true;
                $errors['form'] = 'This account is temporarily locked. Try again in '
                    . $lockSeconds . ' seconds.';
                nb_log('LOGIN_BLOCKED', [
                    'username' => $username,
                    'user_id' => $user['id_number'] ?? null,
                    'details' => json_encode(['reason' => 'account_locked', 'seconds_left' => $lockSeconds], JSON_UNESCAPED_SLASHES),
                ]);
            } elseif ($user === null || !password_verify($password, (string) $user['password_hash'])) {
                $failure = nb_note_login_failure($user, $username, 'login');
                $errors['form'] = 'Invalid username or password.';
                $showForgot = true;
                if (!empty($failure['locked'])) {
                    $lockSeconds = $failure['seconds'];
                    $lockUser = $user;
                    $errors['form'] = 'Invalid username or password. The account is locked for '
                        . $lockSeconds . ' seconds because of repeated failures.';
                }
                if (!empty($failure['ip_blocked'])) {
                    $ipSeconds = $failure['ip_seconds'];
                    $errors['form'] = 'Too many failed attempts from your network. This IP is blocked for '
                        . $ipSeconds . ' more seconds.';
                }
            } elseif ((int) $user['is_verified'] !== 1) {
                $errors['form'] = 'Please verify your e-mail address before logging in.';
            } else {
                $otp = nb_otp_create($user['username'], $user['id_number'], 'login', $user['email'], false);
                $_SESSION['pending_otp'] = [
                    'purpose' => 'login',
                    'user_id' => $user['id_number'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'started_at' => time(),
                    'expires_at' => $otp['expires_at'] ?? (time() + $seed['otp_minutes'] * 60),
                    'last_sent' => time(),
                ];
                unset($_SESSION['old']);
                nb_redirect('verify_otp.php');
            }
        }
    }
}

$formLocked = $lockSeconds > 0 || $ipSeconds > 0;
$lockShow = max($lockSeconds, $ipSeconds);
$isIpLock = $ipSeconds > 0;
$disabled = $formLocked ? ' disabled' : '';
nb_render_header('login', ['title' => 'Log-in']);
?>
<section class="page-head">
    <p class="eyebrow">Welcome back</p>
    <h1>Log-in</h1>
    <p class="lede">
        Step 1 is your username, password and CAPTCHA. Step 2 is a 6-digit code sent to your
        registered e-mail. No session is created until both steps pass.
    </p>
</section>

<?php if (!empty($errors['form'])): ?>
    <div class="flash flash--error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<?php if ($formLocked): ?>
    <div class="lock-notice" data-lock-seconds="<?= (int) $lockShow ?>">
        <strong><?= $isIpLock ? 'Network temporarily blocked' : 'Account temporarily locked' ?></strong>
        <p>
            <?= $isIpLock ? 'Too many failures from this IP address.' : 'Too many failed attempts on this account.' ?>
            Try again in <span data-lock-countdown><?= (int) $lockShow ?></span> seconds.
            The timer is enforced by the server; reloading the page will not reset it.
        </p>
    </div>
<?php endif; ?>

<div class="auth-layout">
    <form method="post" action="<?= e(nb_url('login.php')) ?>" class="form-card narrow-form"
          data-validate="login" data-lock-seconds="<?= (int) $lockShow ?>" novalidate id="login-form">
        <?= nb_csrf_field() ?>
        <?= nb_input($errors, 'username', 'Username', $username, [
            'required' => true,
            'maxlength' => $seed['username_max'],
            'autocomplete' => 'username',
            'attrs' => $disabled,
        ]) ?>
        <?= nb_password_input($errors, 'password', 'Password', [
            'required' => true,
            'maxlength' => 64,
            'attrs' => $disabled,
        ]) ?>
        <?= nb_captcha_field($errors, ['disabled' => $formLocked]) ?>
        <p class="field-help">A wrong username and a wrong password receive exactly the same message.</p>
        <div class="form-actions">
            <button type="submit" class="btn btn-large" data-lock-disable<?= $disabled ?>>Log-in</button>
            <p class="form-note">
                <?php if ($formLocked): ?>
                    <span class="disabled-link" aria-disabled="true">Please register here</span>
                <?php else: ?>
                    <a href="<?= e(nb_url('register.php')) ?>" data-lock-disable>Please register here</a>
                <?php endif; ?>
            </p>
        </div>
    </form>

    <aside class="card side-card">
        <h2>Before you log in</h2>
        <ul class="check-list">
            <li>Your account must already be verified by e-mail.</li>
            <li>After <?= (int) $seed['forgot_after'] ?> consecutive failures, a “Forgot Password?” link appears.</li>
            <li>Three failures lock the account for <?= (int) $seed['lock_tier1'] ?> seconds. The next tiers are longer.</li>
            <li><?= (int) $seed['ip_threshold'] ?> failures from one IP in <?= (int) $seed['ip_window_minutes'] ?> minutes block that IP.</li>
        </ul>
        <?php if ($showForgot): ?>
            <p class="forgot-line"><a class="text-link" href="<?= e(nb_url('forgot_password.php')) ?>">Forgot Password? Reset Here</a></p>
        <?php endif; ?>
        <p class="muted">Every successful log-in is reported in the admin’s monitoring dashboard.</p>
    </aside>
</div>
<?php
nb_render_footer();