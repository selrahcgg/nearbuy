<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';
nb_require_login();

$user = nb_current_user();
if ($user === null) {
    nb_redirect('login.php');
}
$questions = nb_user_questions((string) $user['id_number']);
$tin = nb_decrypt($user['tin_encrypted'] ?? null);
$accountTypes = nb_account_type_options();
$categories = nb_business_category_options();
$fullName = trim($user['first_name'] . ' ' . ($user['middle_name'] ?? '') . ' ' . $user['family_name']
    . ' ' . ($user['name_extension'] ?? ''));
$lockSeconds = nb_account_lock_seconds($user);
nb_render_header('profile', ['title' => 'My account']);
?>
<section class="page-head split-head">
    <div>
        <p class="eyebrow">My account</p>
        <h1><?= e($fullName) ?></h1>
        <p class="lede">Signed in as <strong><?= e($user['username']) ?></strong>
            <span class="pill"><?= e($user['role'] === 'admin' ? 'Administrator' : 'Member') ?></span></p>
    </div>
    <div class="head-actions">
        <?php if ($user['role'] === 'admin'): ?>
            <a class="btn" href="<?= e(nb_url('dashboard.php')) ?>">Monitoring dashboard</a>
        <?php endif; ?>
        <a class="btn btn-secondary" href="<?= e(nb_url('index.php')) ?>">Home</a>
    </div>
</section>

<div class="profile-grid">
    <section class="card">
        <h2>Identity</h2>
        <dl class="detail-list">
            <dt>ID Number</dt><dd><?= e($user['id_number']) ?></dd>
            <dt>First Name</dt><dd><?= e($user['first_name']) ?></dd>
            <dt>Middle Name</dt><dd><?= e($user['middle_name'] ?: '—') ?></dd>
            <dt>Family Name</dt><dd><?= e($user['family_name']) ?></dd>
            <dt>Name Extension</dt><dd><?= e($user['name_extension'] ?: '—') ?></dd>
            <dt>Birthdate</dt><dd><?= e(date('F j, Y', strtotime((string) $user['birthdate']))) ?> (age <?= (int) $user['age'] ?>)</dd>
            <dt>Email</dt><dd><?= e($user['email']) ?></dd>
            <dt>Mobile Number</dt><dd><?= e($user['mobile_number']) ?></dd>
        </dl>
    </section>

    <section class="card">
        <h2>Address</h2>
        <dl class="detail-list">
            <dt>Purok / Street</dt><dd><?= e($user['purok_street']) ?></dd>
            <dt>Barangay</dt><dd><?= e($user['barangay']) ?></dd>
            <dt>Municipality / City</dt><dd><?= e($user['city_municipality']) ?></dd>
            <dt>Province</dt><dd><?= e($user['province']) ?></dd>
            <dt>Country</dt><dd><?= e($user['country']) ?></dd>
            <dt>ZIP Code</dt><dd><?= e($user['zip_code']) ?></dd>
        </dl>
    </section>

    <section class="card">
        <h2>NearBuy profile</h2>
        <dl class="detail-list">
            <dt>Account Type</dt><dd><?= e($accountTypes[$user['account_type']] ?? $user['account_type']) ?></dd>
            <dt>Business Name</dt><dd><?= e($user['business_name'] ?: '—') ?></dd>
            <dt>Business Category</dt><dd><?= e($categories[$user['business_category']] ?? '—') ?></dd>
            <dt>TIN</dt>
            <dd>
                <?php if ($tin !== null): ?>
                    <span class="sensitive"><?= e($tin) ?></span>
                    <span class="badge badge-ok">Decrypted for the owner</span>
                <?php else: ?>
                    —
                <?php endif; ?>
            </dd>
        </dl>
        <p class="field-help">The TIN is stored with AES-256-CBC encryption and is decrypted only on this page, for you.</p>
    </section>

    <section class="card">
        <h2>Account security</h2>
        <dl class="detail-list">
            <dt>Status</dt>
            <dd>
                <?php if ((int) $user['is_verified'] === 1): ?>
                    <span class="badge badge-ok">Verified</span>
                <?php else: ?>
                    <span class="badge badge-warn">Not verified</span>
                <?php endif; ?>
            </dd>
            <dt>Consent given</dt><dd><?= e($user['consent_at'] ? date('F j, Y g:i A', strtotime((string) $user['consent_at'])) : '—') ?></dd>
            <dt>Password last changed</dt>
            <dd><?= e($user['password_changed_at'] ? date('F j, Y g:i A', strtotime((string) $user['password_changed_at'])) : '—') ?></dd>
            <dt>Failed attempts since last log-in</dt><dd><?= (int) $user['failed_logins'] ?></dd>
            <dt>Lockout tier</dt><dd><?= (int) $user['lockout_tier'] ?></dd>
            <dt>Locked now?</dt>
            <dd><?= $lockSeconds > 0 ? 'Yes, for ' . (int) $lockSeconds . ' more seconds' : 'No' ?></dd>
            <dt>Account created</dt><dd><?= e(date('F j, Y g:i A', strtotime((string) $user['created_at']))) ?></dd>
        </dl>
        <p class="muted">To change your password, log out and use <a href="<?= e(nb_url('forgot_password.php')) ?>">Forgot Password</a>.
            The change is protected by a security answer, an e-mail code and a three-password history check.</p>
    </section>
</div>

<section class="card">
    <h2>Your security questions</h2>
    <p class="muted">The answers are stored as one-way hashes. They are never shown back to anyone, including the administrator.</p>
    <ol class="question-review">
        <?php foreach ($questions as $question): ?>
            <li><strong>Q<?= (int) $question['question_id'] ?>:</strong> <?= e($question['question_text']) ?></li>
        <?php endforeach; ?>
    </ol>
</section>
<?php
nb_render_footer();