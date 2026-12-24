<?php
declare(strict_types=1);

const CONFIG_FILE = __DIR__ . '/../config.php';

function config(string $key): mixed
{
    static $config = null;
    if ($config === null) {
        if (!is_file(CONFIG_FILE)) {
            throw new SetupError('config.php is missing. Open install.php in your browser to create it.');
        }
        $config = require CONFIG_FILE;
    }
    return $config[$key] ?? null;
}

function connect(string $host, int $port, string $name, string $user, string $password): PDO
{
    return new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

/** The shared connection. The installer passes one in, because config.php doesn't exist yet. */
function db(?PDO $use = null): PDO
{
    static $pdo = null;
    if ($use !== null) {
        $pdo = $use;
    }
    if ($pdo === null) {
        try {
            $pdo = connect(config('db_host'), config('db_port') ?? 3306, config('db_name'), config('db_user'), config('db_pass'));
        } catch (PDOException $e) {
            throw new SetupError('CharKeeper could not connect to MySQL. Check that it is running and that the details in config.php are right.', 0, $e);
        }
    }
    return $pdo;
}

/** Run a query with bound values. */
function query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** Run $work inside a transaction and return its result. Inside another transaction, it becomes part of that one. */
function transaction(callable $work): mixed
{
    if (db()->inTransaction()) {
        return $work();
    }
    db()->beginTransaction();
    try {
        $result = $work();
        db()->commit();
        return $result;
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}

/** A problem with the installation. The message is safe to show in the browser. */
class SetupError extends RuntimeException
{
}
