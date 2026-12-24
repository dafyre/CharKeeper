<?php
declare(strict_types=1);

// Player versus player: challenging someone, and inviting them to CharKeeper first.

const INVITE_DAYS = 7;

/** Challenges to and from this user, oldest first. */
function list_challenges(int $userId): array
{
    return query(
        'SELECT h.id, h.challenger_id, h.rested, h.declined, a.username AS challenger, b.username AS opponent,
                c.name, c.level, c.class
         FROM challenges h
         JOIN users a ON a.id = h.challenger_id
         JOIN users b ON b.id = h.opponent_id
         JOIN characters c ON c.id = h.character_id
         WHERE h.challenger_id = ? OR (h.opponent_id = ? AND h.declined = 0) ORDER BY h.id',
        [$userId, $userId]
    )->fetchAll();
}

/** Returns a message. */
function send_challenge(int $userId, array $post): string
{
    $opponent = query('SELECT id, username FROM users WHERE username = ?', [mb_substr(input('opponent', $post), 0, 33)])->fetch();
    if (!$opponent) {
        throw new InvalidArgumentException('No player has that username. Check the spelling with them.');
    }
    if ((int) $opponent['id'] === $userId) {
        throw new InvalidArgumentException('That’s you. To play both sides yourself, start an encounter between your own characters.');
    }
    $rested = isset($post['rested']);
    $c = find_fighter($userId, input('character', $post), $rested);
    query('DELETE FROM challenges WHERE challenger_id = ? AND opponent_id = ? AND declined = 1', [$userId, $opponent['id']]);
    try {
        query(
            'INSERT INTO challenges (challenger_id, opponent_id, character_id, rested) VALUES (?, ?, ?, ?)',
            [$userId, $opponent['id'], $c['id'], (int) $rested]
        );
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1062) { // duplicate key
            throw new InvalidArgumentException("You already have a challenge waiting for {$opponent['username']}. Withdraw it first to change it.");
        }
        throw $e;
    }
    return "Challenge sent. {$opponent['username']} will see it on their Encounters page.";
}

/** Accept a challenge with one of your characters. Returns the new encounter's id. */
function accept_challenge(int $userId, array $post): int
{
    return transaction(function () use ($userId, $post): int {
        $challenge = query(
            'SELECT * FROM challenges WHERE id = ? AND opponent_id = ? AND declined = 0 FOR UPDATE',
            [(int) input('challenge', $post), $userId]
        )->fetch();
        if (!$challenge) {
            throw new InvalidArgumentException('That challenge isn’t open any more.');
        }
        $rested = (bool) $challenge['rested'];
        $challengerId = (int) $challenge['challenger_id'];
        $fighters = [
            find_fighter($challengerId, (string) $challenge['character_id'], $rested),
            find_fighter($userId, input('character', $post), $rested),
        ];
        query('DELETE FROM challenges WHERE id = ?', [$challenge['id']]);
        return create_encounter($challengerId, $userId, $fighters, $rested);
    });
}

function decline_challenge(int $userId, array $post): string
{
    query('UPDATE challenges SET declined = 1 WHERE id = ? AND opponent_id = ?', [(int) input('challenge', $post), $userId]);
    return 'Challenge declined.';
}

/** Take back a challenge you sent, or clear one that was declined. */
function withdraw_challenge(int $userId, array $post): string
{
    query('DELETE FROM challenges WHERE id = ? AND challenger_id = ?', [(int) input('challenge', $post), $userId]);
    return 'Challenge removed.';
}

/** How many challenges and player versus player encounters are waiting for this user. */
function count_waiting(int $userId): int
{
    return (int) query(
        'SELECT (SELECT COUNT(*) FROM challenges WHERE opponent_id = ? AND declined = 0)
              + (SELECT COUNT(*) FROM encounters WHERE waiting_for = ?)',
        [$userId, $userId]
    )->fetchColumn();
}

/** Make a link that lets one person create an account. Only its hash is kept. */
function create_invite(): string
{
    $token = bin2hex(random_bytes(16));
    query('DELETE FROM invites WHERE expires_at <= ?', [time()]);
    query('INSERT INTO invites (token_hash, expires_at) VALUES (?, ?)', [hash('sha256', $token), time() + INVITE_DAYS * 86400]);
    return site_url('register.php') . "?invite=$token";
}

function invite_is_open(string $token): bool
{
    return (bool) query('SELECT 1 FROM invites WHERE token_hash = ? AND expires_at > ?', [hash('sha256', $token), time()])->fetchColumn();
}

/** Create an account with an invite, which uses it up. Returns [user id, null] or [null, what went wrong]. */
function register_with_invite(string $token, string $username, string $password): array
{
    try {
        return transaction(function () use ($token, $username, $password): array {
            $used = query('DELETE FROM invites WHERE token_hash = ? AND expires_at > ?', [hash('sha256', $token), time()]);
            if ($used->rowCount() !== 1) {
                throw new InvalidArgumentException('That invite has already been used.');
            }
            [$userId, $problem] = register_user($username, $password);
            if ($problem !== null) {
                throw new InvalidArgumentException($problem); // puts the invite back
            }
            return [$userId, null];
        });
    } catch (InvalidArgumentException $e) {
        return [null, $e->getMessage()];
    }
}
