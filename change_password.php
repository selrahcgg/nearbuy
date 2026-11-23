<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

$seed = nb_seed();
$reset = $_SESSION['reset_verified'] ?? null;
$validReset = is_array($reset)
    && !empty($reset['user_id'])
    && !empty($reset['nonce'])
    && (time() - (int) ($reset['at'] ?? 0)) <= 600;

if (!$validReset) {
    unset($_SESSION['reset_verified']);
    nb_abort(403, 'Access denied',
        'Change Password can only be opened after a security answer and a correct e-mail code have been verified.');
}

$user = nb_user_by_id((string) $reset['user_id']);
if ($user === null) {
    unset($_SESSION['reset_verified']);
    nb_abort(403, 'Access denied', 'The reset session is no longer valid. Please start again.');
}

$errors = [];
if (nb_is_post()) {
    nb_require_csrf();

    $password = (string) nb_post('password');
    $confirm = (string) nb_post('password_confirm');

    $lengthError = nb_validate_password($password);
    if ($lengthError !== null) {
        $errors['password'] = $lengthError;
    } elseif (nb_password_score($password)['label'] === 'Weak') {
        $errors['password'] = 'Your password is too weak. Use at least '
            . $seed['password_min'] . ' characters with upper case, lower case, numbers or symbols.';
    } elseif (nb_password_reused((string) $user['id_number'], $password)) {
        $errors['password'] = 'You cannot reuse a recent password.';
    }

    if ($confirm === '') {
        $errors['password_confirm'] = 'Re-enter Password is required.';
    } elseif (!isset($errors['password']) && $password !== $confirm) {
        $errors['password_confirm'] = 'Mismatch Password.';
    }

    if (!nb_has_errors($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo = nb_db();
        try {
            $pdo->beginTransaction();
            nb_execute(
                'UPDATE users SET password_hash = ?, password_changed_at = ?, updated_at = ? WHERE id_number = ?',
                [$hash, nb_now(), nb_now(), $user['id_number']]
            );
            nb_password_history_record((string) $user['id_number'], $hash);
            nb_log('PASSWORD_CHANGED', [
                'username' => $user['username'],
                'user_id' => $user['id_number'],
                'details' => json_encode(['flow' => 'forgot_password'], JSON_UNESCAPED_SLASHES),
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            nb_write_app_log('Password change failed: ' . $e->getMessage());
            $errors['form'] = 'We could not change your password. Please try again.';
        }

        if (!nb_has_errors($errors)) {
            // The reset is used up: reloading or going back cannot replay it.
            unset($_SESSION['reset_verified']);
            nb_otp_cancel_all((string) $user['username'], 'reset');
            nb_password_changed_alert_and_log($user);
            nb_flash('success', 'Successfully Change Password.');
            nb_redirect('login.php');
        }
    }
}

nb_render_header('change_password', ['title' => 'Change Password']);
?>
<section class="page-head">
    <p class="eyebrow">Step 3 of 3</p>
    <h1>Change Password</h1>
    <p class="lede">
        Choose a new password for <strong><?= e($user['username']) ?></strong>. The last three
        passwords cannot be reused, and the reset link cannot be replayed.
    </p>
</section>

<?php if (!empty($errors['form'])): ?>
    <div class="flash flash--error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<div class="auth-layout">
    <form method="post" action="<?= e(nb_url('change_password.php')) ?>" class="form-card narrow-form"
          data-validate="change" data-password-min="<?= (int) $seed['password_min'] ?>" novalidate>
        <?= nb_csrf_field() ?>
        <?= nb_password_input($errors, 'password', 'Enter Password', [
            'required' => true,
            'strength' => true,
            'maxlength' => 64,
            'help' => 'At least ' . $seed['password_min'] . ' characters. Weak is not accepted.',
        ]) ?>
        <?= nb_password_input($errors, 'password_confirm', 'Re-enter Password', [
            'required' => true,
            'maxlength' => 64,
        ]) ?>
        <div class="form-actions">
            <button type="submit" class="btn btn-large">Change Password</button>
            <p class="form-note"><a href="<?= e(nb_url('login.php')) ?>">Cancel</a></p>
        </div>
    </form>
    <aside class="card side-card">
        <h2>Password rules</h2>
        <ul class="check-list">
            <li>Minimum <?= (int) $seed['password_min'] ?> characters, maximum 64.</li>
            <li>Weak passwords are refused; Medium and Strong are accepted.</li>
            <li>The current password and the two before it cannot be reused.</li>
            <li>The reset code is cancelled once the password is changed.</li>
        </ul>
    </aside>
</div>
<?php
nb_render_footer();