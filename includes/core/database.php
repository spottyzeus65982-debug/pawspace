<?php
/**
 * Database connection (NEW file). Use it from any page:
 *
 *   require_once __DIR__ . '/includes/core/database.php';
 *   $statement = db()->prepare('SELECT * FROM users WHERE email = ?');
 *   $statement->execute([$email]);
 *   $user = $statement->fetch();
 *
 * Always pass values through prepare() + execute() (never paste them into the SQL text): that blocks SQL injection.
 */

/** One shared PDO connection per request. Throws RuntimeException when MySQL cannot be reached. */
function db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = require __DIR__ . '/db-config.php';
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        (int) $config['port'],
        $config['database'],
        $config['charset']
    );

    try {
        $connection = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,    // errors become exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,          // rows as ['column' => value]
            PDO::ATTR_EMULATE_PREPARES   => false,                     // real prepared statements
        ]);
    } catch (PDOException $exception) {
        // Keep the original reason in the message (shown by db-test.php), but never print the password.
        throw new RuntimeException('Could not connect to the database: ' . $exception->getMessage(), 0, $exception);
    }
    return $connection;
}
