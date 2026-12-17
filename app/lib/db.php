<?php
declare(strict_types=1);

/**
 * SQLite database in storage/ (a single file: nothing to configure on shared hosting).
 * The first request creates the tables and loads the starting content.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0775, true);
    }
    $file = STORAGE_DIR . '/mgb.sqlite';
    $fresh = !is_file($file);
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000;');
    if ($fresh) {
        $pdo->exec((string) file_get_contents(APP_DIR . '/schema.sql'));
        require APP_DIR . '/seed.php';
        seed_database($pdo);
    }
    return $pdo;
}

/** Run a statement with parameters. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function row(string $sql, array $params = []): ?array
{
    return q($sql, $params)->fetch() ?: null;
}

/** INSERT from a column => value map; returns the new id. */
function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    q("INSERT INTO $table (" . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', array_values($data));
    return (int) db()->lastInsertId();
}

/** UPDATE one row by id from a column => value map. */
function update(string $table, int $id, array $data): void
{
    $set = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE id = ?", [...array_values($data), $id]);
}

/** Random secret kept outside the web root; signs the public form tokens. */
function app_secret(): string
{
    static $secret = null;
    if ($secret) {
        return $secret;
    }
    $file = STORAGE_DIR . '/secret.key';
    if (!is_file($file)) {
        file_put_contents($file, bin2hex(random_bytes(32)), LOCK_EX);
        chmod($file, 0600);
    }
    return $secret = trim((string) file_get_contents($file));
}
