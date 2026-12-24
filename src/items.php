<?php
declare(strict_types=1);

// Items that heal, such as potions. An item heals when it has healing dice.

/** Everyone a character can use an item on from their sheet: id => name, themselves first. */
function item_targets(array $c): array
{
    $party = $c['campaign_id'] === null ? [] : query(
        'SELECT id, name FROM characters WHERE campaign_id = ? ORDER BY name, id',
        [$c['campaign_id']]
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    return [$c['id'] => $c['name']] + $party;
}

/**
 * Take one off a character's healing item. $typed is what the player's own dice showed, or empty to roll here.
 * Call inside a transaction, before healing anyone. Returns [name, amount to heal, how many are left].
 */
function use_up_item(int $characterId, int $itemId, string $typed): array
{
    $item = query('SELECT name, quantity, healing FROM items WHERE id = ? AND character_id = ? FOR UPDATE', [$itemId, $characterId])->fetch();
    if (!$item || $item['healing'] === '') {
        throw new InvalidArgumentException('That item has changed since this page opened. Reload the page and try again.');
    }
    if ($item['quantity'] < 1) {
        throw new InvalidArgumentException("No {$item['name']} left.");
    }
    $amount = roll_dice($typed === '' ? $item['healing'] : $typed, false);
    query('UPDATE items SET quantity = quantity - 1 WHERE id = ?', [$itemId]);
    return [$item['name'], max(0, min(9999, $amount)), $item['quantity'] - 1];
}

/** What happened, for the table log. */
function item_message(string $actor, string $target, string $item, int $amount, string $typed): string
{
    return "$actor uses $item" . ($actor === $target ? '' : " on $target") . ": heals $amount."
        . ($typed === '' ? '' : " Typed in: amount $typed.");
}

/**
 * Use a healing item from the character's sheet, on themselves or on someone in the same campaign.
 * Returns a message, or null if the character isn't this user's.
 */
function use_item(int $userId, int $id, int $itemId, array $post): ?string
{
    $campaignId = query('SELECT campaign_id FROM characters WHERE id = ? AND user_id = ?', [$id, $userId])->fetchColumn();
    if ($campaignId === false) {
        return null;
    }
    return transaction(function () use ($userId, $id, $itemId, $post, $campaignId): string {
        $target = $actor = ['id' => $id, 'is_character' => true];
        $campaign = null;
        if ($campaignId !== null) {
            // Locked before any character, in the same order as campaign_action().
            $campaign = find_campaign($userId, $campaignId, true);
            $actor = $campaign['fighters']["c$id"] ?? throw new InvalidArgumentException('This character isn’t in that campaign any more. Reload the page.');
            $target = $campaign['fighters']['c' . (int) (input('target', $post) ?: $id)] ?? throw new InvalidArgumentException('They aren’t in this campaign any more.');
            if ($campaign['round'] > 0 && $actor['initiative'] !== null && !$campaign['gm_mode']) {
                if ($campaign['turn'] !== $actor['key']) {
                    throw new InvalidArgumentException("A fight is on, so wait for {$actor['name']}’s turn to use an item.");
                }
                if ($actor['current_hp'] === 0) {
                    throw new InvalidArgumentException("{$actor['name']} is down and can’t act.");
                }
            }
        }
        $typed = read_dice($post, 'rolled', 'what your dice show');
        // Characters are locked before their items, as when a sheet is saved.
        query('SELECT id FROM characters WHERE id = ? FOR UPDATE', [$id])->fetch();
        [$name, $amount, $left] = use_up_item($id, $itemId, $typed);
        apply_hit_points($target, 'heal', $amount);
        if ($campaign !== null) {
            add_campaign_log($campaignId, $userId, item_message($actor['name'], $target['name'], $name, $amount, $typed));
        }
        return "Used $name" . ($target['id'] === $id ? " and healed $amount." : ". {$target['name']} heals $amount.") . ' ' . ($left ?: 'None') . ' left.';
    });
}
