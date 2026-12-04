<?php
/**
 * NearBuy — configuration TEMPLATE (safe to commit).
 *
 * Copy this file to  C:\xampp\nearbuy-private\config.php  (outside the web root)
 * and replace every placeholder. The real config.php is listed in .gitignore.
 *
 * The application also accepts the environment variable NEARBUY_CONFIG to point
 * at another path, and falls back to <project>/config/config.php for portability.
 */
return [
    'app' => [
        // Your approved "prospect name" — shown above the header on every page.
        'system_name' => 'NearBuy',
        'owner_name'  => 'Your Full Name',
        'base_url'    => 'http://localhost/nearbuy',
        'timezone'    => 'Asia/Manila',
        'debug'       => false,
    ],

    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'nearbuy_secure',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],

    'seed' => [
        // FAKE sample value (never your real number). Replace it with your own student
        // number: the last two digits give D1 (second-to-last) and D2 (last), which drive
        // every limit and timer. Keep your real number only in the private config.php.
        'student_no' => '2023-00056',
        // FAKE demonstration passwords, used only when generating sql/seed.sql. Replace them in
        // the private config.php with the real demo passwords; real values never belong here.
        'demo_passwords' => [
            'admin' => 'SampleAdmin123!',
            'jdelacruz' => 'SampleUser123!',
            'mreyes' => 'SampleUser456!',
        ],
    ],

    'mail' => [
        // 'auto' = SMTP when real credentials are set, otherwise spool locally.
        'transport'  => 'auto',
        'host'       => 'smtp.gmail.com',
        'port'       => 587,
        'secure'     => 'tls',
        'username'   => 'your.address@gmail.com',
        'password'   => 'your-16-char-app-password',
        'from_email' => 'your.address@gmail.com',
        'from_name'  => 'NearBuy Security',
        'spool_dir'  => 'C:/xampp/nearbuy-private/mail',
    ],

    'crypto' => [
        // base64 of exactly 32 random bytes. Generate with:
        //   php -r "echo base64_encode(random_bytes(32));"
        'key' => 'CHANGE_ME_32_RANDOM_BYTES_BASE64',
    ],

    'captcha' => [
        'length' => 6,
    ],

    'logs' => [
        'php_error' => 'C:/xampp/nearbuy-private/logs/php-errors.log',
        'app'       => 'C:/xampp/nearbuy-private/logs/app.log',
    ],
];