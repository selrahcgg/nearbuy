<?php
/**
 * Image CAPTCHA using PHP GD (protection S7).
 *
 * The answer lives only in the server session; the image contains no data the
 * browser can read. Verification is always server-side and is single-use:
 * every attempt (success or failure) clears the old answer, and the next image
 * request creates a new one.
 */
declare(strict_types=1);

function nb_captcha_alphabet(): string
{
    // No 0/O/1/I/L — removes the most common human reading mistakes.
    return 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
}

function nb_captcha_generate(): string
{
    $alphabet = nb_captcha_alphabet();
    $length = max(5, min(6, (int) nb_config('captcha.length', 6)));
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    $_SESSION['captcha'] = [
        'code' => $code,
        'created_at' => time(),
        'used' => false,
    ];
    return $code;
}

function nb_captcha_verify(string $input, string $form = 'form'): bool
{
    $stored = $_SESSION['captcha'] ?? null;
    $input = trim($input);
    $ok = false;
    $reason = 'missing';

    if (is_array($stored) && !empty($stored['code'])) {
        $age = time() - (int) ($stored['created_at'] ?? 0);
        if ($age > 600) {
            $reason = 'expired';
        } elseif ($input === '') {
            $reason = 'empty';
        } else {
            $expected = strtoupper((string) $stored['code']);
            $given = strtoupper($input);
            $ok = hash_equals($expected, $given);
            $reason = $ok ? 'ok' : 'wrong';
        }
    }

    // A CAPTCHA is good for exactly one check.
    unset($_SESSION['captcha']);

    if (!$ok) {
        nb_log('CAPTCHA_FAILED', [
            'details' => json_encode(['form' => $form, 'reason' => $reason], JSON_UNESCAPED_SLASHES),
        ]);
    }
    return $ok;
}

/** Draw the PNG. Must be called before any output. */
function nb_captcha_render(): void
{
    if (!function_exists('imagecreatetruecolor')) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'CAPTCHA is unavailable: the GD extension is not loaded.';
        return;
    }

    $code = nb_captcha_generate();
    $width = 190;
    $height = 62;
    $img = imagecreatetruecolor($width, $height);

    $bg = imagecolorallocate($img, 241, 248, 247);
    imagefilledrectangle($img, 0, 0, $width, $height, $bg);

    // Soft noise dots.
    for ($i = 0; $i < 520; $i++) {
        $c = imagecolorallocate($img, random_int(160, 220), random_int(170, 225), random_int(170, 225));
        imagesetpixel($img, random_int(0, $width - 1), random_int(0, $height - 1), $c);
    }

    // Noise lines.
    for ($i = 0; $i < 9; $i++) {
        $c = imagecolorallocate($img, random_int(110, 190), random_int(150, 210), random_int(150, 210));
        imageline(
            $img,
            random_int(0, 20),
            random_int(4, $height - 4),
            random_int($width - 20, $width - 1),
            random_int(4, $height - 4),
            $c
        );
    }

    $font = 'C:/Windows/Fonts/arialbd.ttf';
    $useTtf = is_file($font);
    $x = 12;
    for ($i = 0; $i < strlen($code); $i++) {
        $dark = imagecolorallocate($img, random_int(10, 45), random_int(55, 95), random_int(55, 95));
        $ch = $code[$i];
        if ($useTtf) {
            $angle = random_int(-18, 18);
            $size = random_int(24, 29);
            $y = random_int(42, 50);
            imagettftext($img, $size, $angle, $x, $y, $dark, $font, $ch);
            $x += random_int(25, 29);
        } else {
            $fontSize = 5;
            imagestring($img, $fontSize, $x, random_int(20, 40), $ch, $dark);
            $x += 26;
        }
    }

    // A light frame.
    $border = imagecolorallocate($img, 190, 210, 208);
    imagerectangle($img, 0, 0, $width - 1, $height - 1, $border);

    header('Content-Type: image/png');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    imagepng($img);
    imagedestroy($img);
}