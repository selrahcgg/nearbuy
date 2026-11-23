<?php
/**
 * AES-256-CBC encryption for sensitive fields at rest (protection 13).
 *
 * Hashing (passwords, answers, OTPs) is one-way and used only for comparison.
 * Encryption is reversible and used for data we must show the owner later
 * (the TIN / business permit number).
 */
declare(strict_types=1);

function nb_crypto_key(): string
{
    $raw = (string) nb_config('crypto.key', '');
    $key = base64_decode($raw, true);
    if ($key === false || strlen($key) !== 32) {
        throw new RuntimeException('crypto.key must be base64 of 32 bytes.');
    }
    return $key;
}

function nb_encrypt(?string $plain): ?string
{
    if ($plain === null || $plain === '') {
        return null;
    }
    $key = nb_crypto_key();
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        throw new RuntimeException('Encryption failed.');
    }
    return base64_encode($iv . $cipher);
}

function nb_decrypt(?string $payload): ?string
{
    if ($payload === null || $payload === '') {
        return null;
    }
    $raw = base64_decode($payload, true);
    if ($raw === false || strlen($raw) <= 16) {
        return null;
    }
    $key = nb_crypto_key();
    $iv = substr($raw, 0, 16);
    $cipher = substr($raw, 16);
    $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return $plain === false ? null : $plain;
}