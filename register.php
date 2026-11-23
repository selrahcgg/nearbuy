<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

if (nb_is_logged_in()) {
    nb_redirect('profile.php');
}

$seed = nb_seed();
$questions = nb_seeded_questions();

$values = [
    'id_number' => '',
    'first_name' => '',
    'middle_name' => '',
    'last_name' => '',
    'name_extension' => '',
    'name_extension_other' => '',
    'birthdate' => '',
    'age' => '',
    'street' => '',
    'barangay' => '',
    'city' => '',
    'province' => '',
    'country' => 'Philippines',
    'zip_code' => '',
    'email' => '',
    'username' => '',
    'password' => '',
    'password_confirm' => '',
    'answer_a' => '',
    'answer_a_confirm' => '',
    'answer_b' => '',
    'answer_b_confirm' => '',
    'answer_c' => '',
    'answer_c_confirm' => '',
    'account_type' => '',
    'mobile_number' => '',
    'business_name' => '',
    'business_category' => '',
    'tin' => '',
    'privacy_consent' => false,
];
$errors = [];
$received = isset($_GET['received']);

if (nb_is_post() && !$received) {
    nb_require_csrf();

    // Protection 8: a hidden field no person sees. If it is filled, a bot did it.
    if (trim((string) nb_post('website')) !== '') {
        nb_log('HONEYPOT_TRIGGERED', [
            'details' => json_encode(['field' => 'website'], JSON_UNESCAPED_SLASHES),
        ]);
        nb_clear_old();
        nb_redirect('register.php?received=1');
    }

    foreach ($values as $key => $default) {
        if ($key === 'privacy_consent') {
            $values[$key] = isset($_POST['privacy_consent']);
        } elseif (isset($_POST[$key])) {
            $values[$key] = trim((string) $_POST[$key]);
        }
    }

    [$errors, $clean] = nb_validate_registration($_POST);

    // CAPTCHA is verified on the server, not by hiding a button.
    if (!nb_captcha_verify((string) nb_post('captcha'), 'register')) {
        $errors['captcha'] = 'The CAPTCHA code is incorrect. Please try the new code.';
    }

    // Uniqueness checks.
    if (($errors['id_number'] ?? '') === '') {
        $taken = nb_scalar('SELECT COUNT(*) FROM users WHERE id_number = ?', [$values['id_number']]);
        if ((int) $taken > 0) {
            $errors['id_number'] = 'This ID Number is already registered.';
        }
    }
    if (($errors['email'] ?? '') === '') {
        $taken = nb_scalar('SELECT COUNT(*) FROM users WHERE email = ?', [strtolower($values['email'])]);
        if ((int) $taken > 0) {
            $errors['email'] = 'This email is already registered.';
        }
    }
    if (($errors['username'] ?? '') === '') {
        $taken = nb_scalar('SELECT COUNT(*) FROM users WHERE username = ?', [$values['username']]);
        if ((int) $taken > 0) {
            $errors['username'] = 'This username is already taken.';
        }
    }

    if (!nb_has_errors($errors)) {
        $passwordHash = password_hash($clean['password'], PASSWORD_DEFAULT);
        $extension = $clean['name_extension'] === 'Other'
            ? mb_strtoupper($clean['name_extension_other'])
            : $clean['name_extension'];
        $mobile = nb_format_mobile($clean['mobile_number']);
        $tin = $clean['tin'] !== '' ? nb_format_tin($clean['tin']) : '';
        $tinEncrypted = $tin !== '' ? nb_encrypt($tin) : null;

        $pdo = nb_db();
        try {
            $pdo->beginTransaction();
            nb_execute(
                'INSERT INTO users
                    (id_number, first_name, middle_name, family_name, name_extension, birthdate, age,
                     purok_street, barangay, city_municipality, province, country, zip_code,
                     email, username, password_hash, account_type, mobile_number, business_name,
                     business_category, tin_encrypted, role, is_verified, failed_logins, lockout_tier,
                     locked_until, consent_at, password_changed_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0,
                         NULL, ?, ?, ?, ?)',
                [
                    $clean['id_number'],
                    $clean['first_name'],
                    $clean['middle_name'] !== '' ? $clean['middle_name'] : null,
                    $clean['last_name'],
                    $extension !== '' ? $extension : null,
                    $clean['birthdate'],
                    (int) $clean['age'],
                    $clean['street'],
                    $clean['barangay'],
                    $clean['city'],
                    $clean['province'],
                    $clean['country'],
                    $clean['zip_code'],
                    $clean['email'],
                    $clean['username'],
                    $passwordHash,
                    $clean['account_type'],
                    $mobile,
                    $clean['business_name'] !== '' ? $clean['business_name'] : null,
                    $clean['business_category'] !== '' ? $clean['business_category'] : null,
                    $tinEncrypted,
                    'user',
                    nb_now(),
                    nb_now(),
                    nb_now(),
                    nb_now(),
                ]
            );

            $answerKeys = ['answer_a', 'answer_b', 'answer_c'];
            $answerIndex = 0;
            foreach ($questions as $questionId => $questionText) {
                $answerKey = $answerKeys[$answerIndex] ?? 'answer_a';
                $answerIndex++;
                $answer = strtolower(trim((string) ($clean[$answerKey] ?? '')));
                nb_execute(
                    'INSERT INTO auth_answers (id_number, question_id, question_text, answer_hash, created_at)
                     VALUES (?, ?, ?, ?, ?)',
                    [$clean['id_number'], $questionId, $questionText, password_hash($answer, PASSWORD_DEFAULT), nb_now()]
                );
            }

            nb_password_history_record($clean['id_number'], $passwordHash);
            nb_log('REGISTERED', [
                'username' => $clean['username'],
                'user_id' => $clean['id_number'],
                'details' => json_encode(['flow' => 'registration'], JSON_UNESCAPED_SLASHES),
            ]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            nb_write_app_log('Registration insert failed: ' . $e->getMessage());
            if ((string) $e->getCode() === '23000') {
                if (str_contains($e->getMessage(), 'uq_users_email') || str_contains($e->getMessage(), 'email')) {
                    $errors['email'] = 'This email is already registered.';
                } elseif (str_contains($e->getMessage(), 'uq_users_username') || str_contains($e->getMessage(), 'username')) {
                    $errors['username'] = 'This username is already taken.';
                } else {
                    $errors['id_number'] = 'This ID Number is already registered.';
                }
            } else {
                $errors['form'] = 'We could not save your registration. Please try again.';
            }
        }

        if (!nb_has_errors($errors)) {
            $otp = nb_otp_create($clean['username'], $clean['id_number'], 'register', $clean['email'], false);
            $_SESSION['pending_otp'] = [
                'purpose' => 'register',
                'user_id' => $clean['id_number'],
                'username' => $clean['username'],
                'email' => $clean['email'],
                'started_at' => time(),
                'expires_at' => $otp['expires_at'] ?? (time() + $seed['otp_minutes'] * 60),
                'last_sent' => time(),
            ];
            if (empty($otp['mail']['ok'])) {
                nb_flash('warning', 'Your account was saved, but the verification e-mail could not be sent. Use “Resend OTP” on the next page.');
            }
            nb_clear_old();
            nb_redirect('verify_otp.php');
        }
    }

    // Do not wipe the typed password fields; the helpers always render them empty.
    $values['captcha'] = '';
}

nb_render_header('register', ['title' => 'Register']);
?>
<?php if ($received): ?>
    <section class="page-head">
        <p class="eyebrow">Registration</p>
        <h1>Thank you</h1>
        <p class="lede">If your details were valid, a verification code has been sent to your e-mail address.</p>
    </section>
    <div class="card narrow-card center-card">
        <p>You can now <a class="text-link" href="<?= e(nb_url('login.php')) ?>">go to the log-in page</a>.</p>
    </div>
<?php else: ?>
<section class="page-head">
    <p class="eyebrow">Join NearBuy</p>
    <h1>Create your account</h1>
    <p class="lede">
        All fields are validated in your browser and again on the server. Fields with
        <span class="req">*</span> are required; fields marked <span class="optional">optional</span>
        may be left blank. Username: <?= (int) $seed['username_min'] ?>–<?= (int) $seed['username_max'] ?>
        characters. Password: at least <?= (int) $seed['password_min'] ?> characters.
    </p>
</section>

<?php if (!empty($errors['form'])): ?>
    <div class="flash flash--error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(nb_url('register.php')) ?>" class="form-card" data-validate="register"
      data-password-min="<?= (int) $seed['password_min'] ?>"
      data-username-min="<?= (int) $seed['username_min'] ?>"
      data-username-max="<?= (int) $seed['username_max'] ?>"
      data-name-max="<?= (int) $seed['name_max'] ?>" novalidate>
    <?= nb_csrf_field() ?>
    <?= nb_honeypot() ?>

    <section class="form-section">
        <div class="form-section-head">
            <h2>1. Who you are</h2>
            <p>Use your real name. It must match the ID you will present on demo day.</p>
        </div>
        <div class="field-grid">
            <?= nb_input($errors, 'id_number', 'ID Number', $values['id_number'], [
                'required' => true,
                'placeholder' => 'xxxx-xxxx',
                'inputmode' => 'numeric',
                'maxlength' => 9,
                'data' => ['rule' => 'id', 'label' => 'ID Number'],
            ]) ?>
            <?= nb_input($errors, 'birthdate', 'Birthdate', $values['birthdate'], [
                'required' => true,
                'type' => 'date',
                'max' => date('Y-m-d'),
                'data' => ['rule' => 'birthdate', 'label' => 'Birthdate'],
            ]) ?>
            <?= nb_input($errors, 'first_name', 'First Name', $values['first_name'], [
                'required' => true,
                'data' => ['rule' => 'name', 'label' => 'First Name'],
                'help' => 'Letters only, Title Case; maximum ' . $seed['name_max'] . ' characters.',
            ]) ?>
            <?= nb_input($errors, 'middle_name', 'Middle Name', $values['middle_name'], [
                'optional' => true,
                'data' => ['rule' => 'name', 'label' => 'Middle Name'],
            ]) ?>
            <?= nb_input($errors, 'last_name', 'Family Name', $values['last_name'], [
                'required' => true,
                'data' => ['rule' => 'name', 'label' => 'Family Name'],
            ]) ?>
            <div class="field">
                <?= nb_label_html('field-name_extension', 'Name Extension', false, true) ?>
                <select id="field-name_extension" name="name_extension" data-extension-select>
                    <?php foreach (['' => 'None', 'Jr.' => 'Jr.', 'Sr.' => 'Sr.', 'Other' => 'Other'] as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= $values['name_extension'] === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= nb_error_html($errors, 'name_extension') ?>
            </div>
            <div class="field" data-extension-other-wrap>
                <?= nb_label_html('field-name_extension_other', 'Specify extension', false, true) ?>
                <input type="text" id="field-name_extension_other" name="name_extension_other"
                       value="<?= e($values['name_extension_other']) ?>" maxlength="6" autocomplete="off"
                       placeholder="I, II, III, IV, IX, X">
                <?= nb_error_html($errors, 'name_extension_other') ?>
                <p class="field-help">Only when “Other” is selected. Saved exactly as typed.</p>
            </div>
            <div class="field">
                <?= nb_label_html('field-age', 'Age', false) ?>
                <input type="text" id="field-age" name="age" value="<?= e((string) $values['age']) ?>" readonly data-age-output>
                <p class="field-help">Calculated from Birthdate by the server; the browser value is ignored.</p>
            </div>
        </div>
    </section>

    <section class="form-section">
        <div class="form-section-head">
            <h2>2. Contact and address</h2>
            <p>Your e-mail receives verification codes and security alerts.</p>
        </div>
        <div class="field-grid">
            <?= nb_input($errors, 'email', 'Email', $values['email'], [
                'required' => true,
                'type' => 'email',
                'maxlength' => 100,
                'placeholder' => 'you@example.com',
                'autocomplete' => 'email',
                'data' => ['rule' => 'email', 'label' => 'Email'],
                'help' => 'Stored in lowercase. Use an inbox you can open on demo day.',
            ]) ?>
            <?= nb_input($errors, 'mobile_number', 'Mobile Number', $values['mobile_number'], [
                'required' => true,
                'placeholder' => '0917-123-4567',
                'maxlength' => 13,
                'inputmode' => 'tel',
                'data' => ['rule' => 'mobile', 'label' => 'Mobile Number'],
                'help' => '11 digits starting with 09.',
            ]) ?>
            <?= nb_input($errors, 'street', 'Purok / Street', $values['street'], [
                'required' => true,
                'maxlength' => 50,
                'data' => ['rule' => 'street', 'label' => 'Purok / Street'],
            ]) ?>
            <?= nb_input($errors, 'barangay', 'Barangay', $values['barangay'], [
                'required' => true,
                'maxlength' => 50,
                'data' => ['rule' => 'place', 'label' => 'Barangay'],
            ]) ?>
            <?= nb_input($errors, 'city', 'Municipality / City', $values['city'], [
                'required' => true,
                'maxlength' => 50,
                'data' => ['rule' => 'place', 'label' => 'Municipality / City'],
            ]) ?>
            <?= nb_input($errors, 'province', 'Province', $values['province'], [
                'required' => true,
                'maxlength' => 50,
                'data' => ['rule' => 'place', 'label' => 'Province'],
            ]) ?>
            <?= nb_input($errors, 'country', 'Country', $values['country'], [
                'required' => true,
                'maxlength' => 50,
                'data' => ['rule' => 'place', 'label' => 'Country'],
            ]) ?>
            <?= nb_input($errors, 'zip_code', 'ZIP Code', $values['zip_code'], [
                'required' => true,
                'maxlength' => 4,
                'inputmode' => 'numeric',
                'data' => ['rule' => 'zip', 'label' => 'ZIP Code'],
                'help' => 'Exactly 4 digits.',
            ]) ?>
        </div>
    </section>

    <section class="form-section">
        <div class="form-section-head">
            <h2>3. Your NearBuy profile</h2>
            <p>These are the system fields that only NearBuy needs.</p>
        </div>
        <div class="field-grid">
            <?= nb_select($errors, 'account_type', 'Account Type', $values['account_type'], nb_account_type_options(), [
                'required' => true,
                'placeholder' => 'Select one',
                'help' => 'Choose how you will use NearBuy.',
            ]) ?>
            <?= nb_input($errors, 'business_name', 'Business Name', $values['business_name'], [
                'optional' => true,
                'maxlength' => 60,
                'data' => ['rule' => 'business', 'label' => 'Business Name'],
            ]) ?>
            <?= nb_select($errors, 'business_category', 'Business Category', $values['business_category'], nb_business_category_options(), [
                'optional' => true,
                'placeholder' => 'Not applicable',
            ]) ?>
            <?= nb_input($errors, 'tin', 'TIN', $values['tin'], [
                'optional' => true,
                'placeholder' => '000-000-000-000',
                'maxlength' => 17,
                'data' => ['rule' => 'tin', 'label' => 'TIN'],
                'help' => 'Encrypted with AES-256 before it is stored. Shown back only to you.',
            ]) ?>
        </div>
    </section>

    <section class="form-section">
        <div class="form-section-head">
            <h2>4. Log-in details</h2>
            <p>Your username must start with a letter. Your password is stored as a one-way hash.</p>
        </div>
        <div class="field-grid">
            <?= nb_input($errors, 'username', 'Username', $values['username'], [
                'required' => true,
                'maxlength' => $seed['username_max'],
                'autocomplete' => 'username',
                'data' => ['rule' => 'username', 'label' => 'Username'],
                'help' => $seed['username_min'] . '–' . $seed['username_max'] . ' characters: letters and numbers only, starting with a letter.',
            ]) ?>
            <p class="field-help field-help--standalone" id="username-status" aria-live="polite"></p>
            <?= nb_password_input($errors, 'password', 'Password', [
                'required' => true,
                'strength' => true,
                'help' => 'At least ' . $seed['password_min'] . ' characters. Weak passwords cannot be submitted.',
            ]) ?>
            <?= nb_password_input($errors, 'password_confirm', 'Re-enter Password', [
                'required' => true,
            ]) ?>
        </div>
    </section>

    <section class="form-section">
        <div class="form-section-head">
            <h2>5. Three security questions</h2>
            <p>These are your seeded questions. Answers are hashed after being converted to lowercase.</p>
        </div>
        <div class="question-list">
            <?php $labels = ['A', 'B', 'C']; $i = 0; foreach ($questions as $questionId => $questionText): ?>
                <?php $key = 'answer_' . strtolower($labels[$i]); $confirmKey = $key . '_confirm'; ?>
                <div class="question-card">
                    <input type="hidden" name="question_<?= strtolower($labels[$i]) ?>_id" value="<?= (int) $questionId ?>">
                    <p class="question-label"><span>Question <?= e($labels[$i]) ?> · Q<?= (int) $questionId ?></span><?= e($questionText) ?></p>
                    <div class="field-grid">
                        <?= nb_input($errors, $key, 'Your Answer', '', [
                            'required' => true,
                            'maxlength' => 50,
                            'autocomplete' => 'off',
                            'data' => ['rule' => 'answer', 'label' => 'Your Answer'],
                        ]) ?>
                        <?= nb_input($errors, $confirmKey, 'Re-enter Answer', '', [
                            'required' => true,
                            'maxlength' => 50,
                            'autocomplete' => 'off',
                            'data' => ['rule' => 'answer-confirm', 'label' => 'Re-enter Answer', 'confirm-for' => $key],
                        ]) ?>
                    </div>
                </div>
                <?php $i++; endforeach; ?>
        </div>
    </section>

    <section class="form-section">
        <div class="form-section-head">
            <h2>6. Privacy consent</h2>
            <p>The Data Privacy Act of 2012 (RA 10173) requires your consent before we store personal data.</p>
        </div>
        <div class="field checkbox-field <?= nb_error_for($errors, 'privacy_consent') !== '' ? 'has-error' : '' ?>">
            <label class="checkbox-line" for="field-privacy_consent">
                <input type="checkbox" id="field-privacy_consent" name="privacy_consent" value="1"<?= $values['privacy_consent'] ? ' checked' : '' ?>>
                <span>I have read the <a href="<?= e(nb_url('privacy.php')) ?>" target="_blank" rel="noopener">Privacy Notice</a>
                    and agree to the collection and processing of my personal data in accordance with the
                    Data Privacy Act of 2012 (RA 10173).</span>
            </label>
            <?= nb_error_html($errors, 'privacy_consent') ?>
        </div>
    </section>

    <section class="form-section">
        <div class="form-section-head">
            <h2>7. Prove you are a person</h2>
            <p>The answer is checked on the server and replaced after every attempt.</p>
        </div>
        <?= nb_captcha_field($errors) ?>
    </section>

    <div class="form-actions">
        <button type="submit" class="btn btn-large">Register</button>
        <p class="form-note">Already have an account? <a href="<?= e(nb_url('login.php')) ?>">Log-in</a></p>
    </div>
</form>
<?php endif; ?>
<?php
nb_render_footer();