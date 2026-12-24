<?php
declare(strict_types=1);

// Reset a forgotten password from the command line:
//   php bin/set-password.php your-username

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/src/db.php';
require dirname(__DIR__) . '/src/auth.php';

$username = $argv[1] ?? '';
$userId = query('SELECT id FROM users WHERE username = ?', [$username])->fetchColumn();
if (!$userId) {
    fwrite(STDERR, "No account has that username. Usage: php bin/set-password.php your-username\n");
    exit(1);
}
echo "New password for $username (it will show as you type): ";
$password = rtrim((string) fgets(STDIN), "\r\n");
if ($problem = password_problem($password)) {
    fwrite(STDERR, "$problem\n");
    exit(1);
}
query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT), $userId]);
echo "Password changed.\n";
