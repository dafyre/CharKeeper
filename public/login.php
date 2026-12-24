<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (current_user()) {
    redirect('index.php');
}

$username = '';
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_post();
    $username = input('username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    [$userId, $error] = check_login($username, $password);
    if ($userId) {
        sign_in($userId);
        redirect('index.php');
    }
}

$heading = 'Sign in';
$isNew = false;
page_top($heading, null);
require dirname(__DIR__) . '/src/views/account_form.php';
page_bottom();
