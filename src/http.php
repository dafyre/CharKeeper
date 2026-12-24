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
