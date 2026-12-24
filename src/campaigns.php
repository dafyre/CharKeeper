<?php
declare(strict_types=1);

// Campaigns: who is in them, and how things stand. campaign_actions.php changes them.
//
// A character joins as a copy, a full sheet with campaign_id set, so one character can
// be in several stories. Three kinds of people see a campaign:
//   players   see the scene, the party, the map and the shared log
//   GM mode   players a GM has let in: they can also run the game and change the map in gm.php
//   GMs       players with a character marked as GM: they also manage players

const CAMPAIGN_LOG_SHOWN = 100;
const REWARD_ITEMS = 8; // different items a GM can hand out at the end of a fight
const MAX_CREATURES = 60;            // in one campaign
const MAX_PARTY_EACH = 10;           // characters one player can have in a campaign
const MAP_UNITS = 10000;             // positions on a map go from 0 to this, across and down
const MAX_MAP_SIDE = 4096;           // pixels
const MAX_MAP_BYTES = 2000000;       // PHP's usual upload limit is 2 MB. map.js shrinks pictures to fit.
const TOKEN_SIZES = [4 => 'Small', 6 => 'Medium', 9 => 'Large']; // percent of a map's longer side, saved with each map
const DEFAULT_TOKEN_SIZE = 6;

function list_campaigns(int $userId): array
{
    $rows = query(
        'SELECT g.id, g.name, g.description, g.round, m.joined, m.gm_mode,
                EXISTS (SELECT 1 FROM characters c WHERE c.campaign_id = g.id AND c.user_id = m.user_id AND c.is_gm = 1) AS is_gm
         FROM campaign_members m JOIN campaigns g ON g.id = m.campaign_id
         WHERE m.user_id = ? ORDER BY m.joined, g.name, g.id',
        [$userId]
    )->fetchAll();
    $cast = [];
    foreach (query(
        'SELECT c.campaign_id, c.id, c.user_id, c.name, c.is_gm, u.username
         FROM characters c JOIN users u ON u.id = c.user_id
         JOIN campaign_members m ON m.campaign_id = c.campaign_id AND m.user_id = ? ORDER BY c.is_gm DESC, c.name, c.id',
        [$userId]
    ) as $c) {
        $cast[$c['campaign_id']][] = $c;
    }
    return array_map(fn($row) => $row + ['cast' => $cast[$row['id']] ?? []], $rows);
}

function count_invitations(int $userId): int
{
    return (int) query('SELECT COUNT(*) FROM campaign_members WHERE user_id = ? AND joined = 0', [$userId])->fetchColumn();
}

function campaign_name(int $id): string
{
    return (string) query('SELECT name FROM campaigns WHERE id = ?', [$id])->fetchColumn();
}

/** Load a campaign as this user, or null if they aren't in it. Locking it makes other changes wait. */
function find_campaign(int $userId, int $id, bool $lock = false): ?array
{
    $g = query('SELECT * FROM campaigns WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''), [$id])->fetch();
    if (!$g) {
        return null;
    }
    $g['members'] = array_column(query(
        'SELECT m.user_id, m.joined, m.gm_mode, u.username FROM campaign_members m JOIN users u ON u.id = m.user_id
         WHERE m.campaign_id = ? ORDER BY u.username',
        [$id]
    )->fetchAll(), null, 'user_id');
    $me = $g['members'][$userId] ?? null;
    if ($me === null) {
        return null;
    }
    $g['characters'] = campaign_characters($id);
    $g['creatures'] = query('SELECT * FROM campaign_creatures WHERE campaign_id = ? ORDER BY id', [$id])->fetchAll();
    $g['maps'] = campaign_maps($id);
    $g['map'] = null; // the one being shown or changed: pages and campaign_action() choose it
    $g += map_views($g['maps'], $g['characters'], $userId);
    $g['objects'] = campaign_objects($id, $g['maps'], $g['open_maps']);
    $g['gm_ids'] = array_values(array_unique(array_column(array_filter($g['characters'], fn($c) => $c['is_gm'] === 1), 'user_id')));
    $g['user_id'] = $userId;
    $g['joined'] = $me['joined'] === 1;
    $g['is_gm'] = $g['joined'] && in_array($userId, $g['gm_ids'], true);
    $g['gm_mode'] = $g['is_gm'] || ($g['joined'] && $me['gm_mode'] === 1);
    $g['fighters'] = campaign_fighters($g);
    return $g;
}

/** Every character in a campaign, with what derived_stats() needs. Leaves out the player's private notes. */
function campaign_characters(int $id): array
{
    $characters = array_column(query(
        'SELECT c.*, u.username FROM characters c JOIN users u ON u.id = c.user_id WHERE c.campaign_id = ? ORDER BY c.is_gm, c.name, c.id',
        [$id]
    )->fetchAll(), null, 'id');
    foreach ($characters as &$c) {
        unset($c['notes']);
        $c['saves'] = $c['skills'] = [];
    }
    unset($c);
    foreach (query('SELECT s.* FROM character_saves s JOIN characters c ON c.id = s.character_id WHERE c.campaign_id = ?', [$id]) as $row) {
        $characters[$row['character_id']]['saves'][] = $row['ability'];
    }
    foreach (query('SELECT s.* FROM character_skills s JOIN characters c ON c.id = s.character_id WHERE c.campaign_id = ?', [$id]) as $row) {
        $characters[$row['character_id']]['skills'][$row['skill']] = $row['rank_value'];
    }
    return $characters;
}

/** Players see no creatures or objects that a GM hides, that are in the fog, or that are on a map without players. */
function hidden_reasons(array $row, array $maps, array $openMaps): array
{
    $fogged = in_fog($maps[$row['map_id']] ?? null, $row['map_x'], $row['map_y']);
    return [
        'hidden'       => $row['hidden'] === 1 || $fogged || ($row['map_id'] !== null && !in_array($row['map_id'], $openMaps, true)),
        'hidden_by_gm' => $row['hidden'] === 1,
        'fogged'       => $fogged,
    ];
}

/** Characters and creatures in one list: 'c' or 'm' and an id => what they have in common. */
function campaign_fighters(array $campaign): array
{
    $fighters = [];
    foreach (['c' => $campaign['characters'], 'm' => $campaign['creatures']] as $kind => $rows) {
        foreach ($rows as $row) {
            $isCharacter = $kind === 'c';
            $fighters[$kind . $row['id']] = [
                'key' => $kind . $row['id'], 'is_character' => $isCharacter,
                'bonus' => $isCharacter ? derived_stats($row)['initiative'] : $row['initiative_bonus'],
                'mine' => $isCharacter && $row['user_id'] === $campaign['user_id'],
            ] + ($isCharacter ? ['hidden' => false, 'hidden_by_gm' => false, 'fogged' => false] : hidden_reasons($row, $campaign['maps'], $campaign['open_maps'])) + $row;
        }
    }
    return $fighters;
}

/** The sheet a character or creature acts with, or null for a creature without one. */
function fighter_sheet(array $fighter): ?array
{
    if ($fighter['is_character']) {
        return find_character($fighter['user_id'], $fighter['id']);
    }
    if ($fighter['sheet'] === null) {
        return null;
    }
    // What changes in a campaign is kept in the creature's own columns.
    return array_intersect_key($fighter, ['id' => 0, 'name' => 0, 'armor_class' => 0, 'max_hp' => 0, 'current_hp' => 0, 'temp_hp' => 0])
        + from_json($fighter['sheet']);
}

function can_act(array $fighter): bool
{
    return $fighter['is_character'] || $fighter['sheet'] !== null;
}

/** The characters in the fight who lived. At 0 hit points they still count, unless they failed three death saves. */
function fight_survivors(array $fighters): array
{
    return array_filter($fighters, fn($f) => $f['is_character'] && $f['initiative'] !== null && $f['death_failures'] < 3);
}

/** The keys of everyone in the fight, first to act first. Ties go to the higher bonus. */
function fight_order(array $fighters): array
{
    $in = array_filter($fighters, fn($f) => $f['initiative'] !== null);
    uasort($in, fn($a, $b) => [$b['initiative'], $b['bonus'], $a['key']] <=> [$a['initiative'], $a['bonus'], $b['key']]);
    return array_keys($in);
}

/**
 * Whose turn comes after (or, with $step -1, before) $turn. Skips those in $skip unless that is everyone.
 * Returns [key, round]. The round goes up each time the order starts again.
 */
function step_turn(array $order, string $turn, int $round, int $step, array $skip = []): array
{
    if (!$order) {
        return ['', 0];
    }
    if (array_diff($order, $skip) === []) {
        $skip = [];
    }
    $at = array_search($turn, $order, true);
    if ($at === false) {
        $at = $step > 0 ? -1 : count($order);
    }
    do {
        $at += $step;
        if ($at >= count($order)) {
            $at = 0;
            $round++;
        } elseif ($at < 0) {
            if ($round <= 1) {
                return [$turn, $round]; // already at the start of the fight
            }
            $at = count($order) - 1;
            $round--;
        }
    } while (in_array($order[$at], $skip, true));
    return [$order[$at], $round];
}

/** What players can see of a creature's health. */
function condition_word(int $current, int $max): string
{
    return match (true) {
        $current === 0         => 'Down',
        $current * 2 <= $max   => 'Bloodied',
        $current < $max        => 'Hurt',
        default                => 'Unhurt',
    };
}

/**
 * Whether this user can move this icon now. GM mode can always. Players move their own characters:
 * on their turn while a fight is on, and freely the rest of the time. Placing one the first time is always allowed.
 */
function can_move(array $campaign, array $fighter): bool
{
    return $campaign['gm_mode'] || ($fighter['mine'] && ($campaign['round'] === 0 || $fighter['map_x'] === null || $campaign['turn'] === $fighter['key']));
}

/** Newest last. */
function list_campaign_log(int $id, bool $gmMode): array
{
    $rows = query(
        'SELECT l.id, l.user_id, l.body, l.gm_only, UNIX_TIMESTAMP(l.created_at) AS sent_at, u.username
         FROM campaign_log l LEFT JOIN users u ON u.id = l.user_id
         WHERE l.campaign_id = ?' . ($gmMode ? '' : ' AND l.gm_only = 0') . ' ORDER BY l.id DESC LIMIT ' . CAMPAIGN_LOG_SHOWN,
        [$id]
    )->fetchAll();
    return array_reverse($rows);
}

function add_campaign_log(int $campaignId, ?int $userId, string $body, bool $gmOnly = false): void
{
    query(
        'INSERT INTO campaign_log (campaign_id, user_id, body, gm_only) VALUES (?, ?, ?, ?)',
        [$campaignId, $userId, mb_substr($body, 0, 700), (int) $gmOnly]
    );
}

/** Where to load a portrait in a campaign from. Other players' own pictures are only served through the campaign. */
function campaign_portrait_url(array $fighter, int $campaignId): ?string
{
    $key = $fighter['portrait'] ?? '';
    return str_starts_with($key, 'upload-') ? 'portrait.php?id=' . (int) substr($key, 7) . "&campaign=$campaignId" : portrait_url($key);
}

/** The owner of a picture that someone in this campaign uses, or 0 if this user can't see it that way. */
function campaign_picture_owner(int $userId, int $campaignId, int $pictureId): int
{
    $campaign = find_campaign($userId, $campaignId);
    if ($campaign === null || !$campaign['joined']) {
        return 0;
    }
    foreach ($campaign['fighters'] as $creature) {
        if (!$creature['is_character'] && $creature['portrait'] === "upload-$pictureId" && ($campaign['gm_mode'] || player_sees($campaign, $creature))) {
            return (int) query('SELECT user_id FROM portrait_uploads WHERE id = ?', [$pictureId])->fetchColumn();
        }
    }
    foreach ($campaign['characters'] as $c) {
        if ($c['portrait'] === "upload-$pictureId") {
            return $c['user_id'];
        }
    }
    return 0;
}

/**
 * The map picture as [mime type, image, fog version], or null if this user can't see that map.
 * Only GM mode gets the whole picture while there's fog. The version is empty for a whole picture.
 */
function find_map_picture(int $userId, int $mapId, bool $forGm): ?array
{
    $map = query('SELECT * FROM campaign_maps WHERE id = ?', [$mapId])->fetch();
    $campaign = $map ? find_campaign($userId, $map['campaign_id']) : null;
    if ($campaign === null || !$campaign['joined'] || !($campaign['gm_mode'] || in_array($mapId, $campaign['my_maps'], true))) {
        return null;
    }
    if (!$map['fog'] || ($forGm && $campaign['gm_mode'])) {
        return [$map['mime_type'], $map['image'], ''];
    }
    if ($map['fogged_image'] === null) {
        $map['fogged_image'] = paint_fog($map['image'], $map);
        // Not if the fog has changed since.
        query('UPDATE campaign_maps SET fogged_image = ? WHERE id = ? AND explored = ?', [$map['fogged_image'], $mapId, $map['explored']]);
    }
    return ['image/jpeg', $map['fogged_image'], fog_version($map)];
}
