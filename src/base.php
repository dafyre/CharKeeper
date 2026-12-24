<?php
declare(strict_types=1);

// Everything a page needs except a session. install.php uses this directly,
// because there is no database yet.

require __DIR__ . '/db.php';
require __DIR__ . '/http.php';
require __DIR__ . '/session.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/rules.php';
require __DIR__ . '/portraits.php';
require __DIR__ . '/characters.php';
require __DIR__ . '/rolls.php';
require __DIR__ . '/encounters.php';
require __DIR__ . '/items.php';
require __DIR__ . '/challenges.php';
require __DIR__ . '/campaigns.php';
require __DIR__ . '/fog.php';
require __DIR__ . '/map_objects.php';
require __DIR__ . '/maps.php';
require __DIR__ . '/campaign_actions.php';
require __DIR__ . '/upgrade.php';

mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if ($e instanceof SetupError) {
        fail(500, 'CharKeeper isn’t set up yet', $e->getMessage());
    }
    if ($e instanceof PDOException && $e->getCode() === '42S02') { // table not found
        fail(500, 'CharKeeper isn’t set up yet', 'The database tables are missing. Load sql/schema.sql into your database.');
    }
    fail(500, 'Something went wrong', 'Your last change may not have been saved. The details are in the PHP error log.');
});

ob_start();
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
