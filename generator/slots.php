<?php
/**
 * The slot library (brands/slots/): popular real slots with their thumbnails, collected from casino.ru's slot list
 * (its default ranking, 2026-12-07). library.json holds rank, title, provider, slug, image and where each came from;
 * img/<slug>.webp is the 360 × 250 thumbnail. The thumbnails are the providers' game art: placeholders until licensed
 * art replaces them.
 *
 * Casino sites' game strip (showcase, game-strip: the branded landing and the satellite's home and casino pages) shows
 * slots from the library instead of the demo's made-up live tables. The job says how many and which (spec "slots"):
 * - range: each site draws its own set from the library's places «from»–«to», in its own order;
 * - pick: the slots chosen in the job form; when there are more than a site shows, each site draws its own set.
 * The number is even and fills every row of the stacked grid (gen_slots_cols): 2 per row on phones, 3–6 on wider screens.
 * «layout» says whether the strip is a grid or a slider, on its own or like the site's other rows of cards.
 * Each build copies the thumbnails a site shows into its img/ folder.
 */

const GEN_SLOTS_MAX = 48; // the most slots a site shows (blocks/showcase/fields.json allows as many tiles)
const GEN_SLOTS_DEFAULT = ['count' => 8, 'mode' => 'range', 'from' => 1, 'to' => 150, 'picks' => [], 'layout' => 'rows']; // jobs without settings
/** How the strip shows: like the site's rows of cards (the job's «Rows of cards»), a grid or a slider everywhere, or both. */
const GEN_SLOTS_LAYOUTS = ['rows', 'stack', 'swipe', 'both'];
const GEN_SLOTS_PICKS_MAX = 200;

function gen_slots_dir(): string
{
    global $GEN_ROOT;
    return "$GEN_ROOT/brands/slots";
}

/** The library's games, most popular first: [['rank', 'title', 'provider', 'slug', 'image', 'thumb_url', 'page_url'], …]. */
function gen_slots_library(): array
{
    static $games = null;
    if ($games === null) {
        $f = gen_slots_dir() . '/library.json';
        $games = is_file($f) ? (json_decode((string)file_get_contents($f), true)['games'] ?? []) : [];
        $games = array_values(array_filter($games, fn($g) => !empty($g['image']) && is_file(gen_slots_dir() . '/' . $g['image'])));
    }
    return $games;
}

/** A thumbnail's file in the library by its file name («<slug>.webp»), or null. */
function gen_slot_file(string $name): ?string
{
    if (!preg_match('/^[a-z0-9-]+\.webp$/', $name)) {
        return null;
    }
    $f = gen_slots_dir() . "/img/$name";
    return is_file($f) ? $f : null;
}

/**
 * Tiles per row of the stacked grid on wide screens for $n slots, so that every row is full: the most of 6, 5, 4, 3
 * that divides it (2 for two slots); 0 when none does (14, 22, 26, …: a row would stay half empty). Phones show 2 per row.
 */
function gen_slots_cols(int $n): int
{
    if ($n === 2) {
        return 2;
    }
    foreach ([6, 5, 4, 3] as $c) {
        if ($n > 0 && $n % 2 === 0 && $n % $c === 0) {
            return $c;
        }
    }
    return 0;
}

/** The slot counts a job may ask for: even, up to GEN_SLOTS_MAX, filling every row (gen_slots_cols). */
function gen_slots_counts(): array
{
    return array_values(array_filter(range(2, GEN_SLOTS_MAX, 2), 'gen_slots_cols'));
}

/** The job form's slot settings, checked: [settings or null (no library), error or null]. */
function gen_slots_input($in): array
{
    $lib = gen_slots_library();
    if (!$lib) {
        return [null, null];
    }
    $in = is_array($in) ? $in : [];
    $slugs = array_flip(array_column($lib, 'slug'));
    $picks = array_values(array_unique(array_filter((array)($in['picks'] ?? []), fn($s) => is_string($s) && isset($slugs[$s]))));
    $set = ['count' => (int)($in['count'] ?? GEN_SLOTS_DEFAULT['count']), 'mode' => ($in['mode'] ?? '') === 'pick' ? 'pick' : 'range',
        'from' => (int)($in['from'] ?? GEN_SLOTS_DEFAULT['from']), 'to' => (int)($in['to'] ?? GEN_SLOTS_DEFAULT['to']), 'picks' => array_slice($picks, 0, GEN_SLOTS_PICKS_MAX),
        'layout' => in_array($in['layout'] ?? '', GEN_SLOTS_LAYOUTS, true) ? $in['layout'] : 'rows'];
    $max = count($lib);
    return [$set, match (true) {
        !in_array($set['count'], gen_slots_counts(), true) => 'Slots per site: an even number up to 48 that fills every row of the grid (2 per row on phones, 3 to 6 on wider screens), such as 8, 12, 16, 20, 24, 30, 36, 40 or 48.',
        $set['mode'] === 'range' && ($set['from'] < 1 || $set['to'] > $max || $set['from'] > $set['to']) => 'Slot places: from 1 to the size of the library, the first number not above the second.',
        $set['mode'] === 'range' && $set['to'] - $set['from'] + 1 < $set['count'] => 'The places hold fewer slots than each site shows: widen them or show fewer slots.',
        $set['mode'] === 'pick' && count($set['picks']) < $set['count'] => 'Pick at least as many slots as each site shows, or show fewer.',
        default => null,
    }];
}

/** A job's slot settings (the defaults for a job from before they existed). */
function gen_slots_settings(array $spec): array
{
    return is_array($spec['slots'] ?? null) ? $spec['slots'] + GEN_SLOTS_DEFAULT : GEN_SLOTS_DEFAULT;
}

/** The games in an order of their own for $seed (the same on every build). */
function gen_slots_shuffle(array $list, string $seed): array
{
    $key = [];
    foreach ($list as $g) { // md5, not crc32: crc32 orders of similar seeds («…-01», «…-02») come out nearly alike
        $key[$g['slug']] = md5("$seed|{$g['slug']}");
    }
    usort($list, fn($a, $b) => $key[$a['slug']] <=> $key[$b['slug']]);
    return $list;
}

/** The slots one strip shows ($seed: the site, and its page when it has several strips), by the job's settings. */
function gen_slots_pick(array $set, string $seed): array
{
    $lib = gen_slots_library();
    if ($set['mode'] === 'pick') { // the chosen slots, in the order they were picked; a site draws its own set when there are more
        $by = array_column($lib, null, 'slug');
        $pool = array_values(array_filter(array_map(fn($s) => $by[$s] ?? null, $set['picks'])));
        $keep = array_flip(array_column(array_slice(gen_slots_shuffle($pool, $seed), 0, $set['count']), 'slug'));
        $pick = array_values(array_filter($pool, fn($g) => isset($keep[$g['slug']])));
    } else { // its own draw from the places, in its own order
        $pool = array_values(array_filter($lib, fn($g) => $g['rank'] >= $set['from'] && $g['rank'] <= $set['to']));
        $pick = array_slice(gen_slots_shuffle($pool, $seed), 0, $set['count']);
    }
    while ($pick && !gen_slots_cols(count($pick))) { // the library lost slots since the job was saved: rows stay full
        array_pop($pick);
    }
    return $pick;
}

/**
 * The library's slots in a casino site's game strips (config content.games, or content.<page>.games on a multi-page
 * site: the showcase block's game-strip layout), by the job's settings. Returns [config, the thumbnail file names it
 * shows]. Sites without a strip, or with an empty library, are unchanged. $k: the site's place in the job (its number
 * plus the job id), which turns «both» layouts: two sites a slider, two a grid.
 */
function gen_slots_apply(array $cfg, string $siteId, array $spec = [], int $k = 0): array
{
    if (!gen_slots_library()) {
        return [$cfg, []];
    }
    $set = gen_slots_settings($spec);
    $layout = match ($set['layout']) {
        'stack', 'swipe' => $set['layout'],
        'both' => ['swipe', 'stack'][intdiv($k + 1, 2) % 2], // offset from the rows of cards, so it does not follow them
        default => null, // like the site's rows of cards
    };
    $used = [];
    $fill = function (array $games, string $seed) use ($set, $layout, &$used): array {
        $tiles = [];
        foreach (gen_slots_pick($set, $seed) as $g) {
            $file = basename($g['image']);
            $used[$file] = true;
            $tiles[] = ['name' => $g['title'], 'studio' => $g['provider'], 'image' => "img/sl-$file"];
        }
        if (!$tiles) {
            return $games;
        }
        $games['tiles'] = $tiles;
        $games['cols'] = gen_slots_cols(count($tiles)); // tiles per row of the stacked grid on wide screens
        $games['library'] = true; // the block words the section for slots (blocks/showcase/variants/game-strip.php)
        if ($layout) {
            $games['layout'] = $layout; // a grid or a slider whatever the site's rows of cards do
        }
        return $games;
    };
    if (isset($cfg['content']['games']['tiles'])) {
        $cfg['content']['games'] = $fill($cfg['content']['games'], $siteId);
    }
    foreach ($cfg['content'] ?? [] as $page => $c) {
        if (is_array($c) && isset($c['games']['tiles'])) {
            $cfg['content'][$page]['games'] = $fill($c['games'], "$siteId|$page");
        }
    }
    return [$cfg, array_keys($used)];
}

/** Copies the thumbnails a site shows into its img/ folder as sl-<slug>.webp (an earlier build's are removed first). */
function gen_slots_copy(string $siteId, array $files): void
{
    global $GEN_ROOT;
    $dir = "$GEN_ROOT/dist/generated/$siteId/img";
    foreach (glob("$dir/sl-*") ?: [] as $old) {
        @unlink($old);
    }
    foreach ($files as $name) {
        if ($f = gen_slot_file($name)) {
            gen_mkdir($dir);
            copy($f, "$dir/sl-$name");
        }
    }
}

/** After a build: removes the thumbnails no page of the site shows (its strip is an optional section some sites leave out). */
function gen_slots_prune(string $siteId): void
{
    global $GEN_ROOT;
    $dir = "$GEN_ROOT/dist/generated/$siteId";
    $files = glob("$dir/img/sl-*") ?: [];
    if (!$files) {
        return;
    }
    $html = '';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if ($f->getExtension() === 'html') {
            $html .= file_get_contents($f->getPathname());
        }
    }
    foreach ($files as $f) {
        if (!str_contains($html, 'img/' . basename($f))) {
            @unlink($f);
        }
    }
}
