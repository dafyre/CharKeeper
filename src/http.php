<?php
declare(strict_types=1);

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function wants_json(): bool
{
    return ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
}

function send_json(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}

/** Show an error page and stop. Doesn't touch the session or database. */
function fail(int $status, string $title, string $message): never
{
    if (wants_json()) {
        send_json(['error' => $message], $status);
    }
    http_response_code($status);
    page_top($title, null);
    echo '<div class="narrow panel"><h1>' . e($title) . '</h1><p>' . e($message) . '</p><p><a href="index.php">Back to your characters</a></p></div>';
    page_bottom();
    exit;
}

/** The full address of a page on this site, for links people send each other. */
function site_url(string $page): string
{
    // Browsers send Origin with every form, and it is right even behind an HTTPS proxy.
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (!preg_match('#^https?://[^/]+$#D', $origin)) {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $origin = ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
    }
    return $origin . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/' . $page;
}

/**
 * Show a part of the page that live.js keeps up to date. When live.js asks, this
 * sends just that part, or nothing new if it hasn't changed, and stops.
 */
function live_region(string $html, string $title, string $message = ''): string
{
    $version = md5($html);
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && wants_json()) {
        session_abort(); // asking in the background must not overwrite what another request saves
        $same = input('seen', $_GET) === $version;
        send_json(['version' => $version] + ($same ? [] : ['html' => $html, 'title' => "$title · CharKeeper", 'message' => $message]));
    }
    return '<div id="live" data-version="' . $version . '">' . $html . '</div>';
}

/** Read a string from the request, ignoring arrays and bad encoding. */
function input(string $key, ?array $source = null): string
{
    $value = ($source ?? $_POST)[$key] ?? '';
    return is_string($value) && mb_check_encoding($value, 'UTF-8') ? trim($value) : '';
}

/** Store a message to show on the next page. */
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function page_top(string $title, ?array $user, array $scripts = []): void
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    require __DIR__ . '/views/top.php';
}

function page_bottom(): void
{
    require __DIR__ . '/views/bottom.php';
}
