<?php
declare(strict_types=1);

// First-time setup, used by public/install.php.

/** Read the installer form. Returns [settings, errors]. */
function read_install_form(array $post): array
{
    $errors = [];
    $raw = fn(string $key): string => is_string($post[$key] ?? null) ? $post[$key] : '';
    $s = [
        'db_host' => input('db_host', $post),
        'db_port' => read_number(input('db_port', $post), 'Port', 1, 65535, 3306, $errors),
        'db_name' => input('db_name', $post),
        'db_user' => input('db_user', $post),
        'db_pass' => $raw('db_pass'),
        'allow_registration' => isset($post['allow_registration']),
        'username' => input('username', $post),
        'password' => $raw('password'),
    ];
    // These two become part of the connection string, so keep them to safe characters.
    if (!preg_match('/^[A-Za-z0-9._:-]+$/D', $s['db_host'])) {
        $errors[] = 'Enter the database host as a name or address, such as 127.0.0.1.';
    }
    if (!preg_match('/^[A-Za-z0-9_$-]{1,64}$/D', $s['db_name'])) {
        $errors[] = 'Database names can use letters, numbers, dashes and underscores.';
    }
    if ($s['db_user'] === '') {
        $errors[] = 'Enter the database user.';
    }
    if ($problem = username_problem($s['username'])) {
        $errors[] = $problem;
    }
    if ($problem = password_problem($s['password'])) {
        $errors[] = $problem;
    }
    if ($s['password'] !== $raw('password_again')) {
        $errors[] = 'The two admin passwords don’t match.';
    }
    return [$s, $errors];
}

/** Connect with the typed-in details, creating the database if it is missing and we are allowed to. */
function connect_for_install(array $s): PDO
{
    $open = fn(string $name): PDO => connect($s['db_host'], $s['db_port'], $name, $s['db_user'], $s['db_pass']);
    try {
        try {
            return $open($s['db_name']);
        } catch (PDOException $e) {
            if ($e->getCode() !== 1049) { // unknown database
                throw $e;
            }
            $open('')->exec("CREATE DATABASE `{$s['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            return $open($s['db_name']);
        }
    } catch (PDOException $e) {
        error_log((string) $e);
        throw new SetupError(match ($e->errorInfo[1] ?? $e->getCode()) {
            1045, 1698 => 'MySQL didn’t accept that database user and password.',
            1044, 1049 => "The database “{$s['db_name']}” doesn’t exist, or this user isn’t allowed to use it. Create it and give the user access, then try again.",
            2002, 2005, 2006 => 'CharKeeper couldn’t reach MySQL at that host and port. Check that it is running. If you used localhost, try 127.0.0.1.',
            default    => 'MySQL refused the connection. The details are in the PHP error log.',
        }, 0, $e);
    }
}

/** Create the tables and the admin account, or leave the database as it was. */
function install_database(PDO $pdo, string $username, string $password): void
{
    $sql = file_get_contents(dirname(__DIR__) . '/sql/schema.sql');
    preg_match_all('/^CREATE TABLE (\w+)/m', $sql, $matches);
    $tables = $matches[1];

    $existing = array_intersect($tables, $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN));
    if ($existing) {
        throw new SetupError('That database already has CharKeeper tables, so nothing was changed. Use an empty database, or copy config.example.php to config.php and fill it in to reconnect to this one.');
    }

    db($pdo);
    $created = [];
    try {
        $statements = explode(';', preg_replace('/^--.*$/m', '', $sql));
        foreach (array_filter(array_map('trim', $statements)) as $i => $statement) {
            $pdo->exec($statement);
            $created[] = $tables[$i];
        }
        [$userId, $problem] = register_user($username, $password);
        if ($problem) {
            throw new SetupError($problem);
        }
        query('UPDATE users SET is_admin = 1 WHERE id = ?', [$userId]);
    } catch (Throwable $e) {
        // Remove only the tables made just now, newest first, so you can try again.
        foreach (array_reverse($created) as $table) {
            $pdo->exec("DROP TABLE $table");
        }
        if ($e instanceof PDOException) {
            error_log((string) $e);
            throw new SetupError('MySQL couldn’t create the tables, so nothing was kept. Check that the database user is allowed to create tables. The details are in the PHP error log.', 0, $e);
        }
        throw $e;
    }
}

function config_contents(array $s): string
{
    $keys = ['db_host', 'db_port', 'db_name', 'db_user', 'db_pass', 'allow_registration'];
    $values = array_intersect_key($s, array_flip($keys));
    return "<?php\n// Written by CharKeeper's installer. Keep this file private: it holds your database password.\n\nreturn "
        . var_export($values, true) . ";\n";
}

/** Write config.php without ever replacing one. Returns whether it worked. */
function write_config(string $contents): bool
{
    $file = @fopen(CONFIG_FILE, 'x');
    if (!$file) {
        return false;
    }
    chmod(CONFIG_FILE, 0640);
    $written = fwrite($file, $contents) === strlen($contents);
    fclose($file);
    if (!$written) {
        unlink(CONFIG_FILE);
    }
    return $written;
}

/**
 * There is no session before setup, so the form is protected by matching a
 * hidden field against a cookie that other sites can't read or send.
 */
function install_token(): string
{
    $token = $_COOKIE['charkeeper_install'] ?? '';
    if (!is_string($token) || !preg_match('/^[0-9a-f]{64}$/D', $token)) {
        $token = bin2hex(random_bytes(32));
        setcookie('charkeeper_install', $token, ['httponly' => true, 'samesite' => 'Strict']);
    }
    return $token;
}
