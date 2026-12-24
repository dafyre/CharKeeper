<?php
declare(strict_types=1);

require __DIR__ . '/base.php';

if (!is_file(CONFIG_FILE)) {
    redirect('install.php');
}
upgrade_database();
start_session();
