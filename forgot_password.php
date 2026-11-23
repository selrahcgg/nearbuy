<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

if (nb_is_logged_in()) {
    nb_redirect('profile.php');
}

$seed = nb_seed();
$ipSeconds = nb_ip_block_seconds();
$errors = [];
$forgot = $_SESSION['forgot'] ?? null;
if (is_array($forgot) && time() - (int) ($forgot['started_at'] ?? 0) > 900) {
    unset($_SESSION['forgot']);
    $forgot = null;
}

// If the OTP step is already in progress, do not show the earlier steps again.
$pending = nb_pending_otp();
if ($pending !== null && ($pending['purpose'] ?? '') === 'reset') {
    nb_redirect('verify_otp.php');
}

$stage = is_array($forgot) && ($forgot['stage'] ?? '') === 'question' ? 'question' : 'identify';
$username = '';
$user = null;
$questions = nb_seeded_questions();
$lockSeconds = 0;

if (nb_is_post()) {
    nb_require_csrf();
    $action = (string) nb_post('action', 'identify');

    if ($action === 'identify') {
        $username = trim((string) nb_post('username'));
        if ($ipSeconds > 0) {
            $errors['form'] = 'Too many failed attempts from your network. This IP is blocked for '
                . $ipSeconds . ' more seconds.';
        } elseif (!nb_captcha_verify((string) nb_post('captcha'), 'forgot_password')) {
            $errors['captcha'] = 'The CAPTCHA code is incorrect. Please try the new code.';
        } else {
            if ($username === '') {
                $errors['username'] = 'Username is required.';
            } else {
                $user = nb_user_by_username($username);
                $_SESSION['forgot'] = [
                    'username' => $username,
                    'user_id' => $user['id_number'] ?? null,
                    'stage' => 'question',
                    'started_at' => time(),
                ];
                nb_log('RESET_REQUESTED', [
                    'username' => $username,
                    'user_id' => $user['id_number'] ?? null,
                    'details' => json_encode(['user_exists' => $user !== null], JSON_UNESCAPED_SLASHES),
                ]);
                // Same redirect and same question screen whether or not the account exists.
                nb_redirect('forgot_password.php?step=question');
            }
        }
    } elseif ($action === 'answer') {
        if (!is_array($forgot) || ($forgot['stage'] ?? '') !== 'question') {
            nb_redirect('forgot_password.php');
        }
        $username = (string) $forgot['username'];
        $userId = (string) ($forgot['user_id'] ?? '');
        $user = $userId !== '' ? nb_user_by_id($userId) : null;
        $questions = $user !== null ? nb_user_questions($userId) : nb_seeded_questions();
        $questionId = (int) nb_post('question_id');
        $answer = trim((string) nb_post('answer'));
        $answerConfirm = trim((string) nb_post('answer_confirm'));

        if (!array_key_exists($questionId, $questions)) {
            $errors['question_id'] = 'Please choose one of your security questions.';
        }
        $answerError = nb_validate_answer($answer, 'Your Answer');
        if ($answerError !== null) {
            $errors['answer'] = $answerError;
        }
        if ($answerConfirm === '') {
            $errors['answer_confirm'] = 'Re-enter Answer is required.';
        } elseif ($answer !== $answerConfirm) {
            $errors['answer_confirm'] = 'Answers do not match.';
        }

        if ($user !== null) {
            $lockSeconds = nb_account_lock_seconds($user);
            if ($lockSeconds > 0) {
                $errors['form'] = 'This account is temporarily locked. Try again in ' . $lockSeconds . ' seconds.';
            }
        }

        if (!nb_has_errors($errors) && $lockSeconds === 0) {
            $correct = false;
            if ($user !== null) {
                $stored = nb_fetch(
                    'SELECT answer_hash FROM auth_answers WHERE id_number = ? AND question_id = ? LIMIT 1',
                    [$user['id_number'], $questionId]
                );
                $correct = $stored !== null
                    && password_verify(strtolower($answer), (string) $stored['answer_hash']);
            }

            if ($user !== null && !$correct) {
                // A wrong answer counts toward the same lockout as a failed log-in.
                $failure = nb_note_login_failure($user, $username, 'reset_answer');
                $errors['form'] = 'Your answer is incorrect.';
                if (!empty($failure['locked'])) {
                    $lockSeconds = $failure['seconds'];
                    $errors['form'] = 'Your answer is incorrect. The account is locked for '
                        . $lockSeconds . ' seconds because of repeated failures.';
                    $user = nb_user_by_id($user['id_number']);
                }
                if (!empty($failure['ip_blocked'])) {
                    $ipSeconds = $failure['ip_seconds'];
                    $errors['form'] = 'Too many failed attempts from your network. This IP is blocked for '
                        . $ipSeconds . ' more seconds.';
                }
            } elseif ($user === null) {
                // Do not reveal that the account does not exist. Skip to the same OTP screen;
                // no code is created, so no code can ever be accepted.
                $_SESSION['pending_otp'] = [
                    'purpose' => 'reset',
                    'user_id' => null,
                    'username' => $username,
                    'email' => '',
                    'started_at' => time(),
                    'expires_at' => time() + $seed['otp_minutes'] * 60,
                    'last_sent' => time(),
                ];
                nb_redirect('verify_otp.php');
            } else {
                $otp = nb_otp_create($user['username'], $user['id_number'], 'reset', $user['email'], false);
                $_SESSION['pending_otp'] = [
                    'purpose' => 'reset',
                    'user_id' => $user['id_number'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'started_at' => time(),
                    'expires_at' => $otp['expires_at'] ?? (time() + $seed['otp_minutes'] * 60),
                    'last_sent' => time(),
                ];
                nb_redirect('verify_otp.php');
            }
        }
    }
}

$forgot = $_SESSION['forgot'] ?? null;
$stage = is_array($forgot) && ($forgot['stage'] ?? '') === 'question' ? 'question' : 'identify';
if (is_array($forgot) && $stage === 'question') {
    $username = (string) ($forgot['username'] ?? $username);
    $userId = (string) ($forgot['user_id'] ?? '');
    $user = $userId !== '' ? nb_user_by_id($userId) : null;
    $questions = $user !== null ? nb_user_questions($userId) : nb_seeded_questions();
    if ($lockSeconds === 0 && $user !== null) {
        $lockSeconds = nb_account_lock_seconds($user);
    }
}

$formLocked = $lockSeconds > 0 || $ipSeconds > 0;
$disabled = $formLocked ? ' disabled' : '';
nb_render_header('forgot_password', ['title' => 'Forgot Password']);
?>
<section class="page-head">
    <p class="eyebrow">Account recovery</p>
    <h1>Forgot Password</h1>
    <p class="lede">
        Identify your account, answer one of your three security questions, then verify a
        6-digit code before you can choose a new password.
    </p>
</section>

<?php if (!empty($errors['form'])): ?>
    <div class="flash flash--error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<?php if ($formLocked): ?>
    <div class="lock-notice" data-lock-seconds="<?= (int) max($lockSeconds, $ipSeconds) ?>">
        <strong><?= $ipSeconds > 0 ? 'Network temporarily blocked' : 'Account temporarily locked' ?></strong>
        <p>Try again in <span data-lock-countdown><?= (int) max($lockSeconds, $ipSeconds) ?></span> seconds.</p>
    </div>
<?php endif; ?>

<?php if ($stage === 'identify'): ?>
    <div class="auth-layout">
        <form method="post" action="<?= e(nb_url('forgot_password.php')) ?>" class="form-card narrow-form"
              data-validate="forgot" data-lock-seconds="<?= (int) $ipSeconds ?>" novalidate>
            <?= nb_csrf_field() ?>
            <input type="hidden" name="action" value="identify">
            <?= nb_input($errors, 'username', 'Username', $username, [
                'required' => true,
                'maxlength' => 150,
                'autocomplete' => 'username',
                'attrs' => $disabled,
                'help' => 'Use the username on your NearBuy account.',
            ]) ?>
            <?= nb_captcha_field($errors, ['disabled' => $formLocked]) ?>
            <div class="form-actions">
                <button type="submit" class="btn btn-large" data-lock-disable<?= $disabled ?>>Continue</button>
                <p class="form-note"><a href="<?= e(nb_url('login.php')) ?>">Back to log-in</a></p>
            </div>
        </form>
        <aside class="card side-card">
            <h2>What happens next</h2>
            <ol class="steps">
                <li>You choose one of your three seeded security questions.</li>
                <li>You type the answer twice; both must match before the hash is checked.</li>
                <li>A 6-digit reset code is sent to your registered e-mail.</li>
                <li>Only after the code is verified can you open Change Password.</li>
            </ol>
            <p class="muted">A wrong answer counts toward the same lockout as a failed log-in.</p>
        </aside>
    </div>
<?php else: ?>
    <form method="post" action="<?= e(nb_url('forgot_password.php')) ?>" class="form-card"
          data-validate="forgot-answer" data-lock-seconds="<?= (int) $lockSeconds ?>" novalidate>
        <?= nb_csrf_field() ?>
        <input type="hidden" name="action" value="answer">
        <p class="otp-recipient">Account: <strong><?= e($username) ?></strong></p>

        <fieldset class="question-picker">
            <legend>Choose the following question</legend>
            <?= nb_error_html($errors, 'question_id') ?>
            <?php $i = 0; foreach ($questions as $questionId => $questionText): ?>
                <label class="radio-line">
                    <input type="radio" name="question_id" value="<?= (int) $questionId ?>"
                        <?= (string) nb_post('question_id', '') === (string) $questionId ? 'checked' : '' ?>
                        <?= $formLocked ? ' disabled' : '' ?>>
                    <span><strong>Q<?= (int) $questionId ?></strong> · <?= e($questionText) ?></span>
                </label>
                <?php $i++; endforeach; ?>
        </fieldset>

        <div class="field-grid">
            <?= nb_input($errors, 'answer', 'Your Answer', '', [
                'required' => true,
                'maxlength' => 50,
                'autocomplete' => 'off',
                'attrs' => $disabled,
                'data' => ['rule' => 'answer', 'label' => 'Your Answer'],
                'help' => 'Letters and spaces only, 2–50 characters. Case is ignored.',
            ]) ?>
            <?= nb_input($errors, 'answer_confirm', 'Re-enter Answer', '', [
                'required' => true,
                'maxlength' => 50,
                'autocomplete' => 'off',
                'attrs' => $disabled,
                'data' => ['rule' => 'answer-confirm', 'label' => 'Re-enter Answer', 'confirm-for' => 'answer'],
            ]) ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-large" data-lock-disable<?= $disabled ?>>Continue to code</button>
            <p class="form-note"><a href="<?= e(nb_url('forgot_password.php')) ?>">Start over</a></p>
        </div>
    </form>
<?php endif; ?>
<?php
nb_render_footer();