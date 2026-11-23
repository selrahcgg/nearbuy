<?php
/**
 * Create (or reset) the administrator account from the command line.
 *
 * The handout requires this: "Create the admin account yourself in the
 * database — never through the registration form." This script is the safe way
 * to do that. It is CLI-only and unreachable from a browser.
 *
 *   php scripts/create_admin.php
 *   php scripts/create_admin.php --username=admin --password=Secret@123 --email=you@gmail.com
 *
 * Options (all optional except --password when creating a brand-new account):
 *   --id=2023-0001            ID Number (primary key)
 *   --username=admin
 *   --email=admin@nearbuy.test
 *   --password=...            omitted -> a strong random password is generated
 *   --first=System  --middle=  --last=Administrator
 *   --answers="adobo,my teacher,mabini street"   three security answers
 *   --reset                   overwrite the password of an existing admin
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Page Not Found\n";
    exit(1);
}

require __DIR__ . '/../php/bootstrap.php';

$options = [
    'id' => '2023-0001',
    'username' => 'admin',
    'email' => 'admin@nearbuy.test',
    'password' => '',
    'first' => 'System',
    'middle' => '',
    'last' => 'Administrator',
    'answers' => 'adobo,admin teacher,admin street',
    'reset' => false,
];
foreach (array_slice($argv, 1) as $arg) {
    if (!preg_match('/^--([a-z]+)(?:=(.*))?$/', $arg, $m)) {
        fwrite(STDERR, "Ignoring unrecognised argument: {$arg}\n");
        continue;
    }
    $key = $m[1];
    $value = $m[2] ?? '1';
    if ($key === 'reset') {
        $options['reset'] = true;
    } elseif (array_key_exists($key, $options)) {
        $options[$key] = (string) $value;
    }
}

$seed = nb_seed();
$questions = nb_seeded_questions();

$answers = array_map('trim', explode(',', (string) $options['answers']));
$answerKeys = array_keys($questions);
if (count($answers) < 3 || count($answerKeys) < 3) {
    fwrite(STDERR, "You must supply three security answers.\n");
    exit(1);
}

$existing = nb_user_by_username((string) $options['username']);
if ($existing !== null && !$options['reset']) {
    fwrite(STDERR, "An account named '{$options['username']}' already exists. Use --reset to change its password.\n");
    exit(1);
}

$password = (string) $options['password'];
$generated = false;
if ($password === '') {
    $password = 'NB!' . bin2hex(random_bytes(6)) . 'aZ9';
    $generated = true;
}

$passwordError = nb_validate_password($password);
if ($passwordError !== null || nb_password_score($password)['label'] === 'Weak') {
    fwrite(STDERR, "The password must be at least {$seed['password_min']} characters and not Weak.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$pdo = nb_db();

try {
    $pdo->beginTransaction();

    if ($existing !== null) {
        nb_execute(
            'UPDATE users SET password_hash = ?, role = \'admin\', is_verified = 1,
                    failed_logins = 0, lockout_tier = 0, locked_until = NULL,
                    password_changed_at = ?, updated_at = ? WHERE id_number = ?',
            [$hash, nb_now(), nb_now(), $existing['id_number']]
        );
        nb_password_history_record((string) $existing['id_number'], $hash);
        $idNumber = (string) $existing['id_number'];
    } else {
        nb_execute(
            'INSERT INTO users
                (id_number, first_name, middle_name, family_name, name_extension, birthdate, age,
                 purok_street, barangay, city_municipality, province, country, zip_code,
                 email, username, password_hash, account_type, mobile_number, business_name,
                 business_category, tin_encrypted, role, is_verified, failed_logins, lockout_tier,
                 locked_until, consent_at, password_changed_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, NULL,
                     \'admin\', 1, 0, 0, NULL, ?, ?, ?, ?)',
            [
                (string) $options['id'],
                (string) $options['first'],
                $options['middle'] !== '' ? (string) $options['middle'] : null,
                (string) $options['last'],
                '1990-01-01',
                nb_calculate_age('1990-01-01') ?? 30,
                'Rizal Street',
                'Poblacion',
                'Butuan City',
                'Agusan del Norte',
                'Philippines',
                '8600',
                strtolower((string) $options['email']),
                (string) $options['username'],
                $hash,
                'both',
                '0917-000-0001',
                nb_now(),
                nb_now(),
                nb_now(),
                nb_now(),
            ]
        );
        $idNumber = (string) $options['id'];

        $index = 0;
        foreach ($questions as $questionId => $questionText) {
            nb_execute(
                'INSERT INTO auth_answers (id_number, question_id, question_text, answer_hash, created_at)
                 VALUES (?, ?, ?, ?, ?)',
                [
                    $idNumber,
                    (int) $questionId,
                    (string) $questionText,
                    password_hash(strtolower($answers[$index]), PASSWORD_DEFAULT),
                    nb_now(),
                ]
            );
            $index++;
        }
        nb_password_history_record($idNumber, $hash);
    }

    nb_log('ADMIN_ACCOUNT_CREATED', [
        'username' => (string) $options['username'],
        'user_id' => $idNumber,
        'details' => json_encode(['via' => 'scripts/create_admin.php', 'reset' => $existing !== null], JSON_UNESCAPED_SLASHES),
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Administrator ready.\n";
echo "  ID Number : {$idNumber}\n";
echo "  Username  : {$options['username']}\n";
echo "  Email     : {$options['email']}\n";
if ($generated) {
    echo "  Password  : {$password}   <-- generated, change it after the first log-in\n";
} else {
    echo "  Password  : (the one you supplied)\n";
}
echo "  Security answers: {$options['answers']}\n";
echo "Log in normally; the admin still needs the e-mailed OTP.\n";
exit(0);
