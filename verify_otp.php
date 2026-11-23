<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

if (nb_is_logged_in()) {
    nb_redirect('profile.php');
}

$pending = nb_pending_otp();
if ($pending === null) {
    nb_flash('error', 'Your verification step expired. Please start again.');
    nb_redirect('login.php');
}

$seed = nb_seed();
$purpose = (string) $pending['purpose'];
$username = (string) $pending['username'];
$email = (string) ($pending['email'] ?? '');
$errors = [];

if (nb_is_post()) {
    nb_require_csrf();
    $action = (string) nb_post('action', 'verify');

    if ($action === 'cancel') {
        nb_otp_cancel_all($username, $purpose);
        nb_pending_clear();
        unset($_SESSION['forgot']);
        nb_flash('info', 'The verification step was cancelled.');
        nb_redirect(nb_pending_redirect_target($pending));
    }

    if ($action === 'resend') {
        if (!empty($pending['user_id'])) {
            $resend = nb_otp_create($username, (string) $pending['user_id'], $purpose, $email, true);
            if (!$resend['ok']) {
                nb_flash('error', $resend['message']);
                nb_redirect('verify_otp.php');
            }
            $_SESSION['pending_otp']['expires_at'] = $resend['expires_at'];
            $_SESSION['pending_otp']['last_sent'] = time();
            nb_flash('success', 'A new 6-digit code was sent. The previous code no longer works.');
        } else {
            // A username that does not exist gets exactly the same visible behaviour.
            $_SESSION['pending_otp']['last_sent'] = time();
            nb_flash('success', 'A new 6-digit code was sent. The previous code no longer works.');
        }
        nb_redirect('verify_otp.php');
    }

    $code = trim((string) nb_post('otp'));
    if (!preg_match('/^\d{6}$/', $code)) {
        $errors['otp'] = 'Please enter the 6-digit code from your e-mail.';
    } else {
        $result = nb_otp_verify($username, $purpose, $code);
        if (!$result['ok']) {
            $errors['otp'] = $result['message'];
        } else {
            if ($purpose === 'register') {
                nb_execute(
                    'UPDATE users SET is_verified = 1, updated_at = ? WHERE id_number = ?',
                    [nb_now(), (string) $pending['user_id']]
                );
                nb_log('ACCOUNT_VERIFIED', [
                    'username' => $username,
                    'user_id' => (string) $pending['user_id'],
                    'details' => json_encode(['purpose' => 'register'], JSON_UNESCAPED_SLASHES),
                ]);
                nb_pending_clear();
                nb_flash('success', 'Your account is verified. You can now log in.');
                nb_redirect('login.php');
            }

            if ($purpose === 'login') {
                $user = nb_user_by_id((string) $pending['user_id']);
                if ($user === null || (int) $user['is_verified'] !== 1) {
                    nb_pending_clear();
                    nb_flash('error', 'This account is not available. Please log in again.');
                    nb_redirect('login.php');
                }
                nb_reset_login_counters($user);
                nb_log('LOGIN_SUCCESS', [
                    'username' => $user['username'],
                    'user_id' => $user['id_number'],
                    'details' => json_encode(['two_step' => true], JSON_UNESCAPED_SLASHES),
                ]);
                nb_pending_clear();
                unset($_SESSION['forgot']);
                nb_session_login($user);
                nb_flash('success', 'You are signed in.');
                nb_redirect($user['role'] === 'admin' ? 'dashboard.php' : 'profile.php');
            }

            if ($purpose === 'reset') {
                $userId = (string) ($pending['user_id'] ?? '');
                if ($userId === '') {
                    nb_pending_clear();
                    nb_flash('error', 'The reset step could not be verified. Please start again.');
                    nb_redirect('forgot_password.php');
                }
                $_SESSION['reset_verified'] = [
                    'user_id' => $userId,
                    'username' => $username,
                    'at' => time(),
                    'nonce' => bin2hex(random_bytes(16)),
                ];
                nb_log('RESET_VERIFIED', [
                    'username' => $username,
                    'user_id' => $userId,
                    'details' => json_encode(['purpose' => 'reset'], JSON_UNESCAPED_SLASHES),
                ]);
                nb_pending_clear();
                unset($_SESSION['forgot']);
                nb_flash('success', 'Code verified. Choose a new password.');
                nb_redirect('change_password.php');
            }
        }
    }
}

$pending = nb_pending_otp();
$state = nb_otp_send_state($username, $purpose);
$expiresLeft = max(0, (int) ($pending['expires_at'] ?? 0) - time());
$heading = match ($purpose) {
    'register' => 'Verify your account',
    'login' => 'Your log-in code',
    'reset' => 'Password reset code',
    default => 'Enter your code',
};
$intro = match ($purpose) {
    'register' => 'Enter the 6-digit code we sent to activate your account.',
    'login' => 'Your password was correct. Enter the 6-digit code to finish signing in and create the session.',
    'reset' => 'Enter the 6-digit code before you can choose a new password.',
    default => 'Enter the 6-digit code we sent to you.',
};

nb_render_header('verify_otp', ['title' => $heading]);
?>
<section class="page-head">
    <p class="eyebrow">Step 2 of 2</p>
    <h1><?= e($heading) ?></h1>
    <p class="lede"><?= e($intro) ?></p>
</section>

<div class="otp-layout">
    <form method="post" action="<?= e(nb_url('verify_otp.php')) ?>" class="form-card otp-card"
          data-validate="otp" data-otp-expires="<?= (int) $expiresLeft ?>" novalidate>
        <?= nb_csrf_field() ?>
        <p class="otp-recipient">Code sent to <strong><?= e(nb_otp_mask_email($email)) ?></strong>
            <?php if ($purpose === 'login'): ?>(account <strong><?= e($username) ?></strong>)<?php endif; ?>.
        </p>
        <div class="field <?= !empty($errors['otp']) ? 'has-error' : '' ?>">
            <label for="field-otp">6-digit code <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="field-otp" name="otp" inputmode="numeric" pattern="\d{6}" maxlength="6"
                   autocomplete="one-time-code" required<?= !empty($errors['otp']) ? ' aria-invalid="true" aria-describedby="err-otp"' : '' ?>>
            <?= nb_error_html($errors, 'otp') ?>
            <p class="field-help">
                The code expires after <?= (int) $seed['otp_minutes'] ?> minutes.
                <span data-otp-countdown-wrap>
                    Time left: <strong data-otp-countdown><?= (int) $expiresLeft ?></strong>.
                </span>
                Three wrong entries cancel this code.
            </p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-large" name="action" value="verify">Verify code</button>
            <button type="submit" class="btn btn-secondary" name="action" value="resend"
                    data-resend-button data-resend-remaining="<?= (int) $state['remaining'] ?>"
                    data-resend-limit="<?= $state['limit_reached'] ? '1' : '0' ?>"
                    <?= $state['can_resend'] ? '' : 'disabled' ?>>
                Resend OTP
            </button>
        </div>
        <p class="field-help" data-resend-note>
            <?php if ($state['limit_reached']): ?>
                Resend limit reached (3 resends per 15 minutes). Please wait before trying again.
            <?php elseif ($state['remaining'] > 0): ?>
                You can resend in <strong data-resend-countdown><?= (int) $state['remaining'] ?></strong> seconds.
            <?php else: ?>
                You can request a new code now. Requesting one cancels the previous code.
            <?php endif; ?>
        </p>
        <p class="form-note">
            <button type="submit" class="link-button" name="action" value="cancel" formnovalidate>Cancel and start over</button>
        </p>
    </form>

    <aside class="card side-card">
        <h2>Why this step exists</h2>
        <p>A password can be stolen. The second code is sent to your inbox, stored only as a hash,
            expires after <?= (int) $seed['otp_minutes'] ?> minutes, and can be used only once.</p>
        <ul class="check-list">
            <li>Wrong code 3 times? The code is cancelled; request a new one.</li>
            <li>New code? The previous one stops working immediately.</li>
            <li>No code in your inbox? Check spam, then use Resend OTP.</li>
        </ul>
        <p class="muted">NearBuy never sends your password, and no e-mail link logs you in directly.</p>
    </aside>
</div>
<?php
nb_render_footer();