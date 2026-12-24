<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/base.php';
require dirname(__DIR__) . '/src/install.php';

if (is_file(CONFIG_FILE)) {
    fail(403, 'CharKeeper is already set up', 'The installer only runs when there is no config.php.');
}

$s = [
    'db_host' => '127.0.0.1', 'db_port' => 3306, 'db_name' => 'charkeeper', 'db_user' => '',
    'allow_registration' => false, 'username' => '',
];
$errors = [];
$token = install_token();
$configToSave = null;
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, input('token'))) {
        fail(400, 'This page was open too long', 'Go back, reload the page and try again.');
    }
    [$s, $errors] = read_install_form($_POST);
    if (!$errors) {
        try {
            install_database(connect_for_install($s), $s['username'], $s['password']);
            $done = true;
            $contents = config_contents($s);
            if (!write_config($contents)) {
                $configToSave = $contents;
            }
        } catch (SetupError $e) {
            $errors[] = $e->getMessage();
        }
    }
    if ($errors) {
        http_response_code(422);
    }
}

page_top($done ? 'Setup finished' : 'Set up CharKeeper', null);
require dirname(__DIR__) . '/src/views/install_form.php';
page_bottom();
