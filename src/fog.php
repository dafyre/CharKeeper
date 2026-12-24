<?php
declare(strict_types=1);

// Fog of war: the parts of a campaign's map that its players haven't explored yet.
//
// A map has a grid of square cells. campaign_maps.explored has a 1 for each cell players can
// see and a 0 for each covered one, row by row. Players get a copy of the picture with the
// covered cells painted over, so nothing under the fog ever reaches their browser.

const FOG_SIDE = 48;                 // cells along a map's longer side
const FOG_BRUSHES = [1 => 'Small', 3 => 'Medium', 6 => 'Large']; // radius in cells
const DEFAULT_FOG_BRUSH = 3;
const FOG_COLOR = [28, 34, 38];
const FOGGED_MAP_SIDE = 2400;        // pixels. Bigger maps are shrunk for players, to keep repainting quick.

/** Columns and rows of a map's grid. */
function fog_grid(int $width, int $height): array
{
    $cell = max($width, $height) / FOG_SIDE;
    return [max(1, (int) round($width / $cell)), max(1, (int) round($height / $cell))];
}

/** Which cells are explored, always the right length for the grid. A new map has none. */
function fog_cells(array $map): string
{
    [$columns, $rows] = fog_grid($map['width'], $map['height']);
    return substr(str_pad($map['explored'], $columns * $rows, '0'), 0, $columns * $rows);
}

/** Whether a place on the map, in MAP_UNITS, is covered. */
function in_fog(?array $map, ?int $x, ?int $y): bool
{
    if ($map === null || !$map['fog'] || $x === null || $y === null) {
        return false;
    }
    [$columns, $rows] = fog_grid($map['width'], $map['height']);
    $column = min($columns - 1, intdiv($x * $columns, MAP_UNITS));
    $row = min($rows - 1, intdiv($y * $rows, MAP_UNITS));
    return fog_cells($map)[$row * $columns + $column] === '0';
}

/** The numbers of the cells within $radius cells of a place on the map. */
function cells_around(array $map, int $x, int $y, int $radius): array
{
    [$columns, $rows] = fog_grid($map['width'], $map['height']);
    $cells = [];
    for ($row = 0; $row < $rows; $row++) {
        for ($column = 0; $column < $columns; $column++) {
            if (hypot($column + .5 - $x * $columns / MAP_UNITS, $row + .5 - $y * $rows / MAP_UNITS) <= $radius) {
                $cells[] = $row * $columns + $column;
            }
        }
    }
    return $cells;
}

/** Covered cells as runs of [row, first column, how many]. */
function fog_runs(array $map): array
{
    [$columns] = fog_grid($map['width'], $map['height']);
    $runs = [];
    foreach (str_split(fog_cells($map), $columns) as $row => $line) {
        preg_match_all('/0+/', $line, $found, PREG_OFFSET_CAPTURE);
        foreach ($found[0] as [$run, $start]) {
            $runs[] = [$row, $start, strlen($run)];
        }
    }
    return $runs;
}

/** The fog as an SVG path, one unit to a cell. map.js draws the same while a GM is painting. */
function fog_path(array $map): string
{
    return implode('', array_map(fn($run) => "M{$run[1]} {$run[0]}h{$run[2]}v1h-{$run[2]}z", fog_runs($map)));
}

/** Changes whenever the fog does, so browsers fetch the picture again. */
function fog_version(array $map): string
{
    return substr(md5(fog_cells($map)), 0, 12);
}

/** Whether this server can paint over this kind of picture. Without that, fog would only be for show. */
function can_fog(string $type): bool
{
    $types = ['image/webp' => 'IMG_WEBP', 'image/png' => 'IMG_PNG', 'image/jpeg' => 'IMG_JPG'];
    return function_exists('imagetypes') && (imagetypes() & IMG_JPG) && (imagetypes() & constant($types[$type])) !== 0;
}

/** The picture with everything unexplored painted over, as a JPEG. */
function paint_fog(string $image, array $map): string
{
    raise_memory_limit();
    $picture = imagecreatefromstring($image) ?: throw new RuntimeException('The map picture couldn’t be opened.');
    [$width, $height] = [imagesx($picture), imagesy($picture)];
    $scale = min(1, FOGGED_MAP_SIDE / max($width, $height));
    $canvas = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
    imagefill($canvas, 0, 0, imagecolorallocate($canvas, 223, 230, 227)); // behind see-through pictures, as on the page
    imagecopyresampled($canvas, $picture, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $width, $height);
    unset($picture);
    [$columns, $rows] = fog_grid($map['width'], $map['height']);
    [$across, $down] = [imagesx($canvas) / $columns, imagesy($canvas) / $rows];
    $fog = imagecolorallocate($canvas, ...FOG_COLOR);
    foreach (fog_runs($map) as [$row, $start, $length]) {
        // Rounded outward, so no sliver of a covered cell is left at its edges.
        imagefilledrectangle(
            $canvas,
            (int) floor($start * $across), (int) floor($row * $down),
            (int) ceil(($start + $length) * $across) - 1, (int) ceil(($row + 1) * $down) - 1,
            $fog
        );
    }
    ob_start();
    imagejpeg($canvas, null, 85);
    return ob_get_clean();
}

/** Turn a photo the way its camera says it should be. Browsers do, but the fog and the icons go by the pixels. */
function upright_map(string $image, string $type): string
{
    if ($type !== 'image/jpeg' || !function_exists('exif_read_data') || !can_fog($type)) {
        return $image;
    }
    $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($image));
    $angle = [3 => 180, 6 => 270, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
    if ($angle === 0) {
        return $image;
    }
    raise_memory_limit();
    $picture = imagecreatefromstring($image);
    if (!$picture) {
        return $image;
    }
    ob_start();
    imagejpeg(imagerotate($picture, $angle, 0), null, 88);
    return ob_get_clean();
}

/** The biggest maps need more than PHP's usual 128 MB to open. */
function raise_memory_limit(): void
{
    $limit = memory_limit();
    if ($limit > 0 && $limit < 256 * 1024 * 1024) {
        ini_set('memory_limit', '256M');
    }
}

/** In bytes. -1 means there is none. */
function memory_limit(): int
{
    $limit = (string) ini_get('memory_limit');
    return (int) $limit * (['K' => 1024, 'M' => 1024 ** 2, 'G' => 1024 ** 3][strtoupper(substr($limit, -1))] ?? 1);
}
