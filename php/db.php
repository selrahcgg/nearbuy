<?php
/**
 * PDO connection. Every query in the project uses prepared statements.
 */
declare(strict_types=1);

function nb_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        (string) nb_config('db.host', '127.0.0.1'),
        (int) nb_config('db.port', 3306),
        (string) nb_config('db.name', 'nearbuy_secure'),
        (string) nb_config('db.charset', 'utf8mb4')
    );

    $pdo = new PDO(
        $dsn,
        (string) nb_config('db.user', 'root'),
        (string) nb_config('db.pass', ''),
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Real prepared statements, never client-side interpolation.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    return $pdo;
}

function nb_fetch(string $sql, array $params = []): ?array
{
    $stmt = nb_db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

function nb_fetch_all(string $sql, array $params = []): array
{
    $stmt = nb_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function nb_execute(string $sql, array $params = []): int
{
    $stmt = nb_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function nb_scalar(string $sql, array $params = [])
{
    $stmt = nb_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}