<?php
/**
 * PHPMailer delivery with a local .eml spool fallback.
 *
 * transport = 'smtp'  always SMTP
 *           = 'spool' always write .eml files to the private spool directory
 *           = 'auto'  SMTP when real credentials exist, otherwise spool;
 *                     if SMTP throws, spool the message so nothing is lost.
 */
declare(strict_types=1);

require_once NB_ROOT . '/vendor/PHPMailer/src/Exception.php';
require_once NB_ROOT . '/vendor/PHPMailer/src/PHPMailer.php';
require_once NB_ROOT . '/vendor/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

function nb_mail_credentials_present(): bool
{
    $user = trim((string) nb_config('mail.username', ''));
    $pass = trim((string) nb_config('mail.password', ''));
    return $user !== '' && $pass !== ''
        && stripos($user, 'your.address') === false
        && stripos($pass, 'your-') === false
        && stripos($pass, 'app-password') === false;
}

function nb_mail_transport(): string
{
    $requested = (string) nb_config('mail.transport', 'auto');
    if ($requested === 'smtp' || $requested === 'spool') {
        return $requested;
    }
    return nb_mail_credentials_present() ? 'smtp' : 'spool';
}

function nb_mail_from(): array
{
    $email = (string) nb_config('mail.from_email', 'no-reply@nearbuy.local');
    $name  = (string) nb_config('mail.from_name', 'NearBuy Security');
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $email = 'no-reply@nearbuy.local';
    }
    return [$email, $name];
}

function nb_spool_dir(): string
{
    $dir = (string) nb_config('mail.spool_dir', sys_get_temp_dir() . '/nearbuy-mail');
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    return $dir;
}

/** Write a standards-shaped multipart .eml file that any mail client can open. */
function nb_spool_mail(string $to, string $subject, string $html, string $text): array
{
    $dir = nb_spool_dir();
    if (!is_dir($dir) || !is_writable($dir)) {
        return ['ok' => false, 'transport' => 'spool', 'error' => 'Spool directory is not writable.'];
    }
    [$fromEmail, $fromName] = nb_mail_from();
    $boundary = 'nb-' . bin2hex(random_bytes(12));
    $safeTo = str_replace(["\r", "\n"], '', $to);
    $safeSubject = str_replace(["\r", "\n"], '', $subject);
    $date = date('r');
    $html = $html === '' ? nl2br(e($text)) : $html;

    $body  = 'Date: ' . $date . "\r\n";
    $body .= 'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . ' <' . $fromEmail . ">\r\n";
    $body .= 'To: <' . $safeTo . ">\r\n";
    $body .= 'Subject: ' . mb_encode_mimeheader($safeSubject, 'UTF-8') . "\r\n";
    $body .= "MIME-Version: 1.0\r\n";
    $body .= 'Content-Type: multipart/alternative; boundary="' . $boundary . "\"\r\n";
    $body .= "X-NearBuy-Transport: spool\r\n\r\n";
    $body .= '--' . $boundary . "\r\n";
    $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $text . "\r\n\r\n";
    $body .= '--' . $boundary . "\r\n";
    $body .= "Content-Type: text/html; charset=UTF-8\r\n";
    $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $body .= $html . "\r\n\r\n";
    $body .= '--' . $boundary . "--\r\n";

    $file = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR
        . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
    $ok = @file_put_contents($file, $body, LOCK_EX) !== false;
    if (!$ok) {
        return ['ok' => false, 'transport' => 'spool', 'error' => 'Could not write the spool file.'];
    }
    return ['ok' => true, 'transport' => 'spool', 'file' => $file, 'error' => null];
}

function nb_smtp_mail(string $to, string $subject, string $html, string $text): array
{
    [$fromEmail, $fromName] = nb_mail_from();
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = (string) nb_config('mail.host', 'smtp.gmail.com');
        $mail->Port       = (int) nb_config('mail.port', 587);
        $mail->SMTPAuth   = true;
        $mail->Username   = (string) nb_config('mail.username', '');
        $mail->Password   = (string) nb_config('mail.password', '');
        $secure = (string) nb_config('mail.secure', 'tls');
        $mail->SMTPSecure = $secure === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPAutoTLS = true;
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text;
        $mail->send();
        return ['ok' => true, 'transport' => 'smtp', 'error' => null];
    } catch (Throwable $e) {
        nb_write_app_log('SMTP send failed: ' . $e->getMessage());
        return ['ok' => false, 'transport' => 'smtp', 'error' => $e->getMessage()];
    }
}

/**
 * Send one message. Always returns an array; never throws to the caller.
 */
function nb_send_mail(string $to, string $subject, string $html, string $text = ''): array
{
    if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
        return ['ok' => false, 'transport' => 'none', 'error' => 'Invalid recipient address.'];
    }
    $transport = nb_mail_transport();
    if ($transport === 'smtp') {
        $result = nb_smtp_mail($to, $subject, $html, $text);
        if ($result['ok']) {
            return $result;
        }
        if ((string) nb_config('mail.transport', 'auto') === 'smtp') {
            return $result;
        }
        // auto: fall back to the spool so the OTP is not lost
        $fallback = nb_spool_mail($to, $subject, $html, $text);
        $fallback['smtp_error'] = $result['error'];
        return $fallback;
    }
    return nb_spool_mail($to, $subject, $html, $text);
}

/* ------------------------------------------------------------------ */
/* Message bodies                                                      */
/* ------------------------------------------------------------------ */

function nb_email_shell(string $heading, string $bodyHtml): string
{
    $system = e((string) nb_config('app.system_name', 'NearBuy'));
    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<title>' . e($heading) . '</title>'
        . '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f4f7f7;color:#16232b;margin:0;padding:24px}'
        . '.card{max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #dbe4e4;border-radius:14px;padding:28px}'
        . 'h1{font-size:20px;margin:0 0 16px;color:#0f4c4c}p{line-height:1.6;margin:0 0 14px}'
        . '.code{font-family:Consolas,monospace;font-size:30px;letter-spacing:8px;font-weight:700;'
        . 'background:#e7f4f2;color:#0f4c4c;border-radius:10px;padding:14px 18px;text-align:center;margin:20px 0}'
        . '.muted{color:#5a6b73;font-size:13px}.foot{max-width:560px;margin:16px auto 0;color:#6b7c84;font-size:12px;text-align:center}'
        . 'a{color:#0f6d6d}table{border-collapse:collapse;width:100%}td{padding:6px 0;vertical-align:top}'
        . 'td.k{color:#5a6b73;width:120px}</style></head><body>'
        . '<div class="card"><h1>' . e($system) . ' · ' . e($heading) . '</h1>' . $bodyHtml . '</div>'
        . '<p class="foot">This is an automated security message from ' . $system . '. Do not reply.</p>'
        . '</body></html>';
}

function nb_otp_purpose_heading(string $purpose): string
{
    return match ($purpose) {
        'register' => 'Verify your account',
        'login'    => 'Your log-in code',
        'reset'    => 'Password reset code',
        default    => 'Your security code',
    };
}

function nb_send_otp_email(string $to, string $username, string $purpose, string $code, int $expiresAt): array
{
    $system = (string) nb_config('app.system_name', 'NearBuy');
    $heading = nb_otp_purpose_heading($purpose);
    $expiryText = date('F j, Y \a\t g:i A', $expiresAt) . ' (Philippine time)';
    $intro = match ($purpose) {
        'register' => 'Use this code to activate your account.',
        'login'    => 'Use this code to finish signing in. Your password alone does not create a session.',
        'reset'    => 'Use this code to continue resetting your password.',
        default    => 'Use this code to continue.',
    };
    $body = '<p>Hello <strong>' . e($username) . '</strong>,</p>'
        . '<p>' . e($intro) . '</p>'
        . '<div class="code">' . e($code) . '</div>'
        . '<p>This code expires on <strong>' . e($expiryText) . '</strong>.</p>'
        . '<p class="muted">If you did not request this code, ignore this email and consider changing your password.</p>';
    $html = nb_email_shell($heading, $body);
    $text = $system . "\n" . $heading . "\n\nHello " . $username . ",\n\n" . $intro
        . "\n\nCode: " . $code . "\nExpires: " . $expiryText
        . "\n\nIf you did not request this code, ignore this email and consider changing your password.";
    return nb_send_mail($to, $system . ' — ' . $heading, $html, $text);
}

function nb_send_lockout_alert(array $user, int $attempts, int $tier): array
{
    $system = (string) nb_config('app.system_name', 'NearBuy');
    $when = date('F j, Y \a\t g:i A') . ' (Philippine time)';
    $ip = nb_client_ip();
    $ua = nb_user_agent();
    $link = nb_url('forgot_password.php');
    $heading = 'Failed sign-in attempts on your account';
    $body = '<p>Hello <strong>' . e($user['first_name'] . ' ' . $user['family_name']) . '</strong>,</p>'
        . '<p>Your account <strong>' . e($user['username']) . '</strong> reached lockout tier '
        . e((string) $tier) . ' after <strong>' . e((string) $attempts) . '</strong> failed sign-in attempts.</p>'
        . '<table><tr><td class="k">Date and time</td><td>' . e($when) . '</td></tr>'
        . '<tr><td class="k">IP address</td><td>' . e($ip) . '</td></tr>'
        . '<tr><td class="k">Browser / device</td><td>' . e(nb_short($ua, 250)) . '</td></tr></table>'
        . '<p>The account is temporarily locked. If this was not you, reset your password now: '
        . '<a href="' . e($link) . '">' . e($link) . '</a></p>'
        . '<p class="muted">We never include the attempted password in these alerts.</p>';
    $html = nb_email_shell($heading, $body);
    $text = $system . ' — ' . $heading . "\n\nAccount: " . $user['username']
        . "\nFailed attempts: " . $attempts . "\nLockout tier: " . $tier
        . "\nDate and time: " . $when . "\nIP address: " . $ip . "\nBrowser: " . nb_short($ua, 250)
        . "\n\nIf this was not you, reset your password now:\n" . $link;
    return nb_send_mail($user['email'], $system . ' — ' . $heading, $html, $text);
}

function nb_send_password_changed_alert(array $user): array
{
    $system = (string) nb_config('app.system_name', 'NearBuy');
    $when = date('F j, Y \a\t g:i A') . ' (Philippine time)';
    $ip = nb_client_ip();
    $ua = nb_user_agent();
    $heading = 'Your password was changed';
    $body = '<p>Hello <strong>' . e($user['first_name'] . ' ' . $user['family_name']) . '</strong>,</p>'
        . '<p>The password for your account <strong>' . e($user['username']) . '</strong> was changed successfully.</p>'
        . '<table><tr><td class="k">Date and time</td><td>' . e($when) . '</td></tr>'
        . '<tr><td class="k">IP address</td><td>' . e($ip) . '</td></tr>'
        . '<tr><td class="k">Browser / device</td><td>' . e(nb_short($ua, 250)) . '</td></tr></table>'
        . '<p>If this was not you, reset your password immediately: <a href="' . e(nb_url('forgot_password.php')) . '">'
        . e(nb_url('forgot_password.php')) . '</a></p>';
    $html = nb_email_shell($heading, $body);
    $text = $system . ' — ' . $heading . "\n\nAccount: " . $user['username']
        . "\nDate and time: " . $when . "\nIP address: " . $ip . "\nBrowser: " . nb_short($ua, 250)
        . "\n\nIf this was not you, reset your password now:\n" . nb_url('forgot_password.php');
    return nb_send_mail($user['email'], $system . ' — ' . $heading, $html, $text);
}