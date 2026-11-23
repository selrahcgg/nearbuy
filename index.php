<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';

$user = nb_is_logged_in() ? nb_current_user() : null;
nb_render_header('home', ['title' => 'Home']);
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">Secure local business directory</p>
        <h1>Find trusted local businesses. Protect your account while you do it.</h1>
        <p class="lede">
            NearBuy stores personal profile and business information for its members, so every
            account is protected by verified email, two-step log-in, seeded lockouts and a live
            security monitoring dashboard.
        </p>
        <div class="hero-actions">
            <?php if ($user !== null): ?>
                <a class="btn" href="<?= e(nb_url('profile.php')) ?>">Open my account</a>
                <?php if (($user['role'] ?? '') === 'admin'): ?>
                    <a class="btn btn-secondary" href="<?= e(nb_url('dashboard.php')) ?>">Monitoring dashboard</a>
                <?php endif; ?>
            <?php else: ?>
                <a class="btn" href="<?= e(nb_url('register.php')) ?>">Create an account</a>
                <a class="btn btn-secondary" href="<?= e(nb_url('login.php')) ?>">Log-in</a>
            <?php endif; ?>
        </div>
        <p class="security-line">
            Every account needs a 6-digit email code. No password alone can create a session.
        </p>
    </div>
    <aside class="hero-card card">
        <h2>What you can do</h2>
        <ul class="check-list">
            <li>Browse verified local businesses</li>
            <li>Create a customer or business-owner profile</li>
            <li>Keep your contact and business details private</li>
            <li>Recover your account with your seeded security questions</li>
        </ul>
        <div class="mini-stat-row">
            <div class="mini-stat"><strong>6</strong><span>OTP digits</span></div>
            <div class="mini-stat"><strong><?= (int) nb_seed()['password_min'] ?></strong><span>min password</span></div>
            <div class="mini-stat"><strong><?= (int) nb_seed()['idle_minutes'] ?></strong><span>min idle timeout</span></div>
        </div>
    </aside>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <p class="eyebrow">Security, built in</p>
            <h2>Four checks before anything opens</h2>
        </div>
        <p class="section-note">Every check runs on the server, not only in the browser.</p>
    </div>
    <div class="feature-grid">
        <article class="card feature">
            <span class="feature-num">01</span>
            <h3>Verified email</h3>
            <p>A 6-digit code is hashed, expires quickly, allows three attempts and can only be used once.</p>
        </article>
        <article class="card feature">
            <span class="feature-num">02</span>
            <h3>Two-step log-in</h3>
            <p>The password is checked first. The session is created only after the e-mailed log-in code is correct.</p>
        </article>
        <article class="card feature">
            <span class="feature-num">03</span>
            <h3>Seeded lockout</h3>
            <p>Failed attempts lock the account for <?= (int) nb_seed()['lock_tier1'] ?>, <?= (int) nb_seed()['lock_tier2'] ?>
                and <?= (int) nb_seed()['lock_tier3'] ?> seconds, and too many failures block the IP.</p>
        </article>
        <article class="card feature">
            <span class="feature-num">04</span>
            <h3>Monitored activity</h3>
            <p>Registration, log-ins, lockouts, OTPs and alerts are written to an append-only log and reviewed by an administrator.</p>
        </article>
    </div>
</section>

<section class="section two-col">
    <div class="card prose-card">
        <h2>Why accounts need protecting</h2>
        <p>
            A NearBuy profile holds a person’s full name, birthdate, home address, e-mail, mobile
            number, and for business owners a business name, category and TIN. That is personal
            information under the Data Privacy Act of 2012 (RA 10173), and the TIN is sensitive
            financial information. The system therefore keeps only what it needs, encrypts the TIN
            at rest, and shows it back only to its owner.
        </p>
        <p><a class="text-link" href="<?= e(nb_url('privacy.php')) ?>">Read the full Privacy Notice</a></p>
    </div>
    <div class="card prose-card">
        <h2>How to join</h2>
        <ol class="steps">
            <li>Register with your real details and three security answers.</li>
            <li>Open the verification e-mail and enter the 6-digit code.</li>
            <li>Log in with your username and password, then enter a second e-mailed code.</li>
        </ol>
        <?php if ($user === null): ?>
            <p><a class="btn" href="<?= e(nb_url('register.php')) ?>">Start registration</a></p>
        <?php endif; ?>
    </div>
</section>
<?php
nb_render_footer();