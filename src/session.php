<?php
declare(strict_types=1);

const SESSION_DAYS = 30;

/**
 * Keeps sessions in MySQL. PHP's default files are often cleaned up after
 * 24 idle minutes, which would sign you out in the middle of a game.
 */
class DbSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $data = query('SELECT data FROM sessions WHERE id_hash = ? AND expires_at > ?', [hash('sha256', $id), time()])->fetchColumn();
        return $data === false ? '' : $data;
    }

    public function write(string $id, string $data): bool
    {
        query('REPLACE INTO sessions (id_hash, data, expires_at) VALUES (?, ?, ?)', [hash('sha256', $id), $data, time() + SESSION_DAYS * 86400]);
        return true;
    }

    public function destroy(string $id): bool
    {
        query('DELETE FROM sessions WHERE id_hash = ?', [hash('sha256', $id)]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return query('DELETE FROM sessions WHERE expires_at <= ?', [time()])->rowCount();
    }

    public function validateId(string $id): bool
    {
        return (bool) query('SELECT 1 FROM sessions WHERE id_hash = ? AND expires_at > ?', [hash('sha256', $id), time()])->fetchColumn();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }
}

function start_session(): void
{
    session_set_save_handler(new DbSessionHandler(), true);
    session_name('charkeeper');
    session_start([
        'use_strict_mode' => true,
        'gc_probability'  => 1,
        'gc_divisor'      => 100,
        'cookie_lifetime' => SESSION_DAYS * 86400,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}
