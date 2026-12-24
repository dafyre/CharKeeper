<?php
declare(strict_types=1);

const MIN_PASSWORD = 8;
const MAX_PASSWORD_BYTES = 72; // bcrypt ignores anything longer
const MAX_LOGIN_FAILURES = 10;

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $id = $_SESSION['user_id'] ?? null;
        $user = $id ? (query('SELECT id, username, is_admin FROM users WHERE id = ?', [$id])->fetch() ?: null) : null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (wants_json()) {
            send_json(['error' => 'Please sign in again.'], 401);
        }
        redirect('login.php');
    }
    return $user;
}

function sign_in(int $userId): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
    $_SESSION['user_id'] = $userId;
}

function password_problem(string $password): ?string
{
    if (mb_strlen($password) < MIN_PASSWORD) {
        return 'Use at least ' . MIN_PASSWORD . ' characters for your password.';
    }
    if (strlen($password) > MAX_PASSWORD_BYTES) {
        return 'Use a password of ' . MAX_PASSWORD_BYTES . ' characters or fewer.';
    }
    return null;
}

function username_problem(string $username): ?string
{
    return preg_match('/^[A-Za-z0-9_-]{3,32}$/D', $username)
        ? null
        : 'Usernames are 3 to 32 letters, numbers, dashes or underscores.';
}

/** Create an account. Returns [user id, null] or [null, what went wrong]. */
function register_user(string $username, string $password): array
{
    if ($problem = username_problem($username) ?? password_problem($password)) {
        return [null, $problem];
    }
    try {
        query('INSERT INTO users (username, password_hash) VALUES (?, ?)', [$username, password_hash($password, PASSWORD_BCRYPT)]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1062) { // duplicate key
            return [null, 'That username is taken.'];
        }
        throw $e;
    }
    return [(int) db()->lastInsertId(), null];
}

/** Check a sign-in. Returns [user id, null] or [null, what went wrong]. */
function check_login(string $username, string $password): array
{
    $username = mb_substr($username, 0, 32);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $failures = (int) query(
        'SELECT COUNT(*) FROM login_attempts WHERE username = ? AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE',
        [$username, $ip]
    )->fetchColumn();
    if ($failures >= MAX_LOGIN_FAILURES) {
        return [null, 'Too many tries. Wait 15 minutes, then try again.'];
    }

    $user = query('SELECT id, password_hash FROM users WHERE username = ?', [$username])->fetch();
    // Hash something either way, so response time doesn't reveal which usernames exist.
    $hash = $user['password_hash'] ?? password_hash('no such user', PASSWORD_BCRYPT);
    if (!password_verify($password, $hash) || !$user) {
        query('INSERT INTO login_attempts (username, ip) VALUES (?, ?)', [$username, $ip]);
        query('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
        return [null, 'That username and password don’t match.'];
    }
    query('DELETE FROM login_attempts WHERE username = ? AND ip = ?', [$username, $ip]);
    return [(int) $user['id'], null];
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Call at the top of every request that changes something. */
function require_valid_post(): void
{
    $sent = $_POST['csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        fail(400, 'This page was open too long', 'Go back, reload the page and try again.');
    }
}
