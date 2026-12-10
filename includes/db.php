<?php
/** Returns one shared PDO connection. Every query in the app uses prepared statements. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/config.php';
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<h1>Database connection failed</h1>'
               . '<p>Check <code>includes/config.php</code> and make sure you ran '
               . '<code>schema.sql</code> and <code>populate.sql</code>.</p>';
            exit;
        }
    }
    return $pdo;
}

/** Run a query and return all rows. */
function query_all(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Run a query and return the first row, or null. */
function query_one(string $sql, array $params = []): ?array
{
    $rows = query_all($sql, $params);
    return $rows[0] ?? null;
}

/** Run a query and return the first column of the first row. */
function query_value(string $sql, array $params = [])
{
    $row = query_one($sql, $params);
    return $row ? array_values($row)[0] : null;
}
