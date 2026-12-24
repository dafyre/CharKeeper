<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

require_valid_post();
$_SESSION = [];
session_regenerate_id(true);
redirect('login.php');
