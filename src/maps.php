<?php
declare(strict_types=1);

// The maps of a campaign, and going from one to another.
//
// Characters, creatures and objects each have a map_id, so a party can split up. Players see the
// maps their own characters are on. Stairs, doors and portals come in connected pairs: link_id is
// the other end, and whoever goes through one arrives beside the other.

const MAX_MAPS = 20; // in one campaign

/** A campaign's maps, without the pictures, oldest first: id => map. */
function campaign_maps(int $campaignId): array
{
    $maps = [];
    foreach (query('SELECT id, name, mime_type, width, height, icon_size, fog, explored FROM campaign_maps WHERE campaign_id = ? ORDER BY id', [$campaignId]) as $map) {
        if ($map['name'] === '') {
            $map['name'] = 'Map ' . (count($maps) + 1);
        }
        // There used to be a smaller and a bigger size.
        $map['icon_size'] = max(min(array_keys(TOKEN_SIZES)), min(max(array_keys(TOKEN_SIZES)), $map['icon_size']));
        $maps[$map['id']] = $map;
    }
    return $maps;
}

/**
 * Who can see which maps. Returns
 *   home_map   where most of the party is: what players see until their own character is on a map
 *   open_maps  the maps that some player sees
 *   my_maps    the ones this user sees as a player
 */
function map_views(array $maps, array $characters, int $userId): array
{
    $placed = array_filter($characters, fn($c) => isset($maps[$c['map_id']]));
    $party = array_filter($placed, fn($c) => !$c['is_gm']) ?: $placed;
    $counts = array_count_values(array_column($party, 'map_id'));
    ksort($counts);
    $home = $counts ? array_search(max($counts), $counts, true) : array_key_first($maps);
    $mine = array_values(array_unique(array_column(array_filter($placed, fn($c) => $c['user_id'] === $userId), 'map_id')));
    return [
        'home_map'  => $home,
        'open_maps' => array_values(array_unique([...array_keys($counts), ...($home === null ? [] : [$home])])),
        'my_maps'   => $mine ?: ($home === null ? [] : [$home]),
    ];
}

/** The map to show as a player: the one asked for, or else wherever their character is. */
function map_for_player(array $campaign, int $asked): ?array
{
    $allowed = $campaign['is_gm'] ? array_keys($campaign['maps']) : $campaign['my_maps'];
    if (in_array($asked, $allowed, true)) {
        return $campaign['maps'][$asked];
    }
    $current = $campaign['fighters'][$campaign['turn']] ?? null;
    $id = $current !== null && $current['mine'] && $current['map_id'] !== null ? $current['map_id'] : ($campaign['my_maps'][0] ?? null);
    return $campaign['maps'][$id] ?? null;
}

/** Whether this user sees a character or creature on the player page. Creatures on maps they aren't on don't show. */
function player_sees(array $campaign, array $fighter): bool
{
    return $fighter['is_character']
        || (!$fighter['hidden'] && ($fighter['map_id'] === null || in_array($fighter['map_id'], $campaign['my_maps'], true) || $fighter['map_id'] === ($campaign['map']['id'] ?? null)));
}

/** Why players can't see a creature or object, for GM mode. */
function hidden_word(array $piece): string
{
    return $piece['hidden_by_gm'] ? 'Hidden' : ($piece['fogged'] ? 'In the fog' : 'No players there');
}

/** The other end of stairs, a door or a portal, or null. */
function other_end(array $campaign, array $object): ?array
{
    return OBJECT_KINDS[$object['kind']]['links'] ?? false ? $campaign['objects']["o{$object['link_id']}"] ?? null : null;
}

/** Whether a door is in the way. Stairs and portals are always open. */
function is_shut(array $object): bool
{
    return OBJECT_KINDS[$object['kind']]['opens'] && !$object['opened'];
}

/** A free place next to where someone arrives, in MAP_UNITS. $taken has the [x, y] of whoever is there already. */
function arrival_spot(array $map, int $x, int $y, array $taken): array
{
    $side = max($map['width'], $map['height']);
    $radius = $side * $map['icon_size'] / 200;
    $toPixels = fn(array $spot): array => [$spot[0] / MAP_UNITS * $map['width'], $spot[1] / MAP_UNITS * $map['height']];
    [$left, $top] = $toPixels([$x, $y]);
    $spots = [];
    foreach ([2.7, 4.9, 7.1] as $ring) { // far enough to keep the name under it readable
        for ($i = 0; $i < 8; $i++) {
            $angle = M_PI / 2 + $i * M_PI / 4; // below first
            $at = [$left + cos($angle) * $ring * $radius, $top + sin($angle) * $ring * $radius];
            if ($at[0] < 0 || $at[1] < 0 || $at[0] > $map['width'] || $at[1] > $map['height']) {
                continue;
            }
            $spot = [(int) round($at[0] / $map['width'] * MAP_UNITS), (int) round($at[1] / $map['height'] * MAP_UNITS)];
            $spots[] = $spot;
            $near = array_filter(array_map($toPixels, $taken), fn($other) => hypot($other[0] - $at[0], $other[1] - $at[1]) < 1.6 * $radius);
            if (!$near) {
                return $spot;
            }
        }
    }
    return $spots[0] ?? [$x, $y]; // crowded, so they share a place
}

// Actions, called from campaign_action()

function rename_map(array $campaign, array $post): string
{
    if ($campaign['map'] === null) {
        throw new InvalidArgumentException('That map is gone.');
    }
    $name = campaign_text($post, 'name', 'The map’s name', 60, true);
    query('UPDATE campaign_maps SET name = ? WHERE id = ?', [$name, $campaign['map']['id']]);
    return "The map is called $name now.";
}

/** Go through stairs, a door or a portal. In GM mode, everyone on the map can go at once. */
function travel(array $campaign, array $post): string
{
    $object = $campaign['objects'][input('through', $post)] ?? null;
    if ($object === null || $object['map_id'] === null || ($object['hidden'] && !$campaign['gm_mode'])) {
        throw new InvalidArgumentException('That isn’t on the map any more.');
    }
    $end = other_end($campaign, $object);
    $map = $campaign['maps'][$end['map_id'] ?? 0] ?? null;
    if ($map === null) {
        throw new InvalidArgumentException("{$object['name']} doesn’t lead anywhere yet.");
    }
    if (is_shut($object) && !$campaign['gm_mode']) {
        throw new InvalidArgumentException("{$object['name']} is closed.");
    }
    $here = array_filter($campaign['fighters'], fn($f) => $f['map_id'] === $object['map_id']);
    $going = input('who', $post) === 'all' && $campaign['gm_mode']
        ? array_filter($here, fn($f) => $f['is_character'])
        : array_intersect_key($here, [input('who', $post) => true]);
    if (!$going) {
        throw new InvalidArgumentException('Choose someone who is on the same map.');
    }
    $there = array_filter($campaign['fighters'], fn($f) => $f['map_id'] === $map['id'] && !isset($going[$f['key']]));
    $taken = array_map(fn($f) => [$f['map_x'], $f['map_y']], array_values($there));
    $uncovered = [];
    foreach ($going as $f) {
        if (!can_move($campaign, $f)) {
            throw new InvalidArgumentException($f['mine'] ? "You can move {$f['name']} on their turn." : 'You can only move your own characters.');
        }
        [$x, $y] = $taken[] = arrival_spot($map, $end['map_x'], $end['map_y'], $taken);
        update_fighter($f, ['map_id' => $map['id'], 'map_x' => $x, 'map_y' => $y]);
        if ($f['is_character']) {
            $uncovered = [...$uncovered, ...cells_around($map, $x, $y, DEFAULT_FOG_BRUSH)];
        }
    }
    if ($uncovered && $map['fog']) { // they can see where they've ended up, and the way back
        set_fog_cells($map, [...$uncovered, ...cells_around($map, $end['map_x'], $end['map_y'], DEFAULT_FOG_BRUSH)], '1');
    }
    $message = join_names(array_column($going, 'name')) . (count($going) > 1 ? ' go through ' : ' goes through ') . "{$object['name']}.";
    $secret = $object['hidden_by_gm'] || !array_filter($going, fn($f) => !$f['hidden']);
    add_campaign_log($campaign['id'], null, $message, $secret);
    return $message;
}

/** Connect stairs, a door or a portal to a new one on a map ("map:ID"), or to one that's already there ("o" and its id). */
function connect_object(array $campaign, array $post): string
{
    $object = posted_object($campaign, $post);
    $to = input('to', $post);
    if (!OBJECT_KINDS[$object['kind']]['links']) {
        throw new InvalidArgumentException('Only stairs, doors and portals lead somewhere.');
    }
    if (str_starts_with($to, 'map:')) {
        $map = $campaign['maps'][(int) substr($to, 4)] ?? throw new InvalidArgumentException('Choose where it leads.');
        if (count($campaign['objects']) >= MAX_OBJECTS) {
            throw new InvalidArgumentException('A campaign can have ' . MAX_OBJECTS . ' objects at a time. Remove some first.');
        }
        query(
            'INSERT INTO campaign_objects (campaign_id, kind, name, contents, opened, hidden, map_id, map_x, map_y) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$campaign['id'], $object['kind'], $object['name'], to_json(['coins' => [], 'items' => []]), $object['opened'], (int) $object['hidden_by_gm'], $map['id'], intdiv(MAP_UNITS, 2), intdiv(MAP_UNITS, 2)]
        );
        $endId = (int) db()->lastInsertId();
        $message = "{$object['name']} leads to {$map['name']} now. The other end is in the middle of that map, so drag it to where it belongs.";
    } else {
        $end = $campaign['objects'][$to] ?? null;
        if ($end === null || $end['id'] === $object['id'] || !OBJECT_KINDS[$end['kind']]['links'] || other_end($campaign, $end) !== null) {
            throw new InvalidArgumentException('Choose where it leads.');
        }
        $endId = $end['id'];
        update_fighter($end, ['opened' => $object['opened']]);
        $message = "{$object['name']} and {$end['name']} are connected.";
    }
    disconnect_object($campaign, $object);
    query('UPDATE campaign_objects SET link_id = ? WHERE id = ?', [$endId, $object['id']]);
    query('UPDATE campaign_objects SET link_id = ? WHERE id = ?', [$object['id'], $endId]);
    return $message;
}

function disconnect_object(array $campaign, array $object): string
{
    query('UPDATE campaign_objects SET link_id = NULL WHERE campaign_id = ? AND (id = ? OR link_id = ?)', [$campaign['id'], $object['id'], $object['id']]);
    return "{$object['name']} doesn’t lead anywhere now.";
}
