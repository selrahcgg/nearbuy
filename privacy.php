<?php
declare(strict_types=1);
require __DIR__ . '/php/bootstrap.php';
$seed = nb_seed();
nb_render_header('privacy', ['title' => 'Privacy Notice']);
?>
<section class="page-head">
    <p class="eyebrow">Republic Act No. 10173</p>
    <h1>Privacy Notice</h1>
    <p class="lede">How NearBuy collects, uses, protects and keeps personal information.</p>
</section>

<div class="prose card">
    <h2>1. Who is responsible</h2>
    <p>
        NearBuy is a student laboratory system for IT 107, Information Assurance and Security 1,
        at Caraga State University. The system owner and data controller for this deployment is
        <strong><?= e((string) nb_config('app.owner_name', 'the NearBuy owner')) ?></strong>.
        Contact: <a href="mailto:<?= e((string) nb_config('mail.from_email', 'no-reply@nearbuy.local')) ?>"><?= e((string) nb_config('mail.from_email', 'no-reply@nearbuy.local')) ?></a>.
    </p>

    <h2>2. What we collect and why</h2>
    <table class="data-table">
        <thead><tr><th>Data</th><th>Why it is needed</th><th>RA 10173 class</th><th>How it is stored</th></tr></thead>
        <tbody>
            <tr><td>ID Number</td><td>Unique account identifier; primary key.</td><td>Personal information</td><td>Plain text (identifier only)</td></tr>
            <tr><td>First, middle, family name and extension</td><td>Identify the account owner.</td><td>Personal information</td><td>Plain text</td></tr>
            <tr><td>Birthdate and calculated age</td><td>Enforce the 18+ eligibility rule.</td><td>Personal information</td><td>Plain text (date)</td></tr>
            <tr><td>Home address (six fields)</td><td>Local business directory and account records.</td><td>Personal information</td><td>Plain text</td></tr>
            <tr><td>Email address</td><td>Deliver OTPs and security alerts; account recovery.</td><td>Personal information</td><td>Plain text, lowercase</td></tr>
            <tr><td>Mobile number</td><td>Contact detail for a buyer or business profile.</td><td>Personal information</td><td>Formatted plain text</td></tr>
            <tr><td>Username and password</td><td>Authenticate the account.</td><td>Personal information</td><td>Username plain; password <strong>hashed</strong></td></tr>
            <tr><td>Three security answers</td><td>Recover an account when the password is lost.</td><td>Personal information</td><td><strong>Hashed</strong> after lowercasing</td></tr>
            <tr><td>Account type</td><td>Choose the customer or business-owner experience.</td><td>Personal information</td><td>Plain text</td></tr>
            <tr><td>Business name and category (optional)</td><td>Describe a local business in the directory.</td><td>Personal information</td><td>Plain text</td></tr>
            <tr><td>TIN (optional)</td><td>Business-owner verification.</td><td>Sensitive personal information (financial)</td><td><strong>AES-256 encrypted</strong></td></tr>
            <tr><td>Consent date and time</td><td>Evidence that consent was given for this notice.</td><td>Personal information</td><td>Plain text timestamp</td></tr>
            <tr><td>IP address, browser and activity events</td><td>Detect attacks, lockouts and monitor the system.</td><td>Personal information</td><td>Append-only activity log</td></tr>
        </tbody>
    </table>
    <p>
        We collect only the fields the system actually uses. Optional fields are marked
        <span class="optional">optional</span> on the registration form and may be left blank.
    </p>

    <h2>3. Legal basis and consent</h2>
    <p>
        We process this information with your consent, given through the required checkbox on the
        registration form: “I have read the Privacy Notice and agree to the collection and
        processing of my personal data in accordance with the Data Privacy Act of 2012 (RA 10173).”
        The checkbox is not pre-ticked, registration is refused if it is not ticked, and the date
        and time of consent are stored with the account.
    </p>

    <h2>4. How the data is protected</h2>
    <ul>
        <li>Passwords, security answers and OTPs are stored with one-way hashes, never as readable text.</li>
        <li>The TIN is encrypted with AES-256-CBC using a random IV and a key kept outside the web root.</li>
        <li>Every database query uses a prepared statement, and every displayed value is escaped against XSS.</li>
        <li>Forms use CSRF tokens; the CAPTCHA and all validation are checked on the server.</li>
        <li>Accounts lock progressively after failed attempts and abusive IP addresses are blocked.</li>
        <li>Sessions regenerate their ID at log-in, use HttpOnly/SameSite cookies and expire after <?= (int) $seed['idle_minutes'] ?> minutes idle.</li>
        <li>Security events are written to an append-only log. Database triggers refuse UPDATE and DELETE on that table.</li>
        <li>Error details go to a log file outside the web root; users never see PHP or SQL errors.</li>
        <li>Configuration secrets (database, SMTP, encryption key) live outside the web root and are excluded from Git.</li>
    </ul>

    <h2>5. How long we keep it</h2>
    <p>
        Active accounts keep their profile while the account exists. Security logs and flags are
        retained for the duration of the laboratory project so that attacks can be investigated.
        When the project is retired, the database is deleted and any local mail spool is removed.
        You may ask the data controller to correct or delete your personal information, subject to
        record-keeping duties.
    </p>

    <h2>6. Who sees it</h2>
    <p>
        Only you can see your full profile, including the decrypted TIN. The system administrator
        can see security events on the read-only monitoring dashboard, but that dashboard never
        shows passwords, security answers, OTPs, or the decrypted TIN. We do not sell or share
        personal information with third parties. E-mail delivery is handled by the configured SMTP
        provider or, in the laboratory, by a local mail spool.
    </p>

    <h2>7. Your rights</h2>
    <p>
        Under RA 10173 you have the right to be informed, to object, to access, to correct, to
        erase or block, to data portability, to file a complaint, and to be indemnified for
        damages. To exercise a right, contact the data controller above.
    </p>

    <h2>8. Changes to this notice</h2>
    <p>
        This notice may be updated when the system changes. The current version is always linked
        from the registration form and the site footer.
    </p>
    <p class="muted">Last updated: <?= e(date('F j, Y')) ?></p>
</div>
<?php
nb_render_footer();