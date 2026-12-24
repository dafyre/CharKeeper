<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}
if (!config('allow_registration')) {
    fail(403, 'Sign-ups are closed', 'This CharKeeper isn’t taking new accounts.');
}

$username = '';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    $username = input('username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    [$userId, $error] = register_user($username, $password);
    if ($userId) {
        sign_in($userId);
        redirect('index.php');
    }
}

$heading = 'Create account';
$isNew = true;
page_top($heading, null);
require dirname(__DIR__) . '/src/views/account_form.php';
page_bottom();
