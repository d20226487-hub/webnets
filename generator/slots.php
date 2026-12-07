<?php
/**
 * The slot library (brands/slots/): popular real slots with their thumbnails, collected from casino.ru's slot list
 * (its default ranking, 2026-12-07). library.json holds rank, title, provider, slug, image and where each came from;
 * img/<slug>.webp is the 360 × 250 thumbnail. The thumbnails are the providers' game art: placeholders until licensed
 * art replaces them.
 *
 * Casino sites' game strip (showcase, game-strip) shows GEN_SLOTS_SHOWN slots from the library instead of the demo's
 * made-up live tables: drawn from the GEN_SLOTS_POOL most popular, a different set on every site (by its id), shown in
 * the library's order. Each build copies the thumbnails a site shows into its img/ folder.
 */

const GEN_SLOTS_SHOWN = 8; // the strip's tiles (blocks/showcase/fields.json allows 8)
const GEN_SLOTS_POOL = 150;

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

/** The slots one site shows: GEN_SLOTS_SHOWN of the most popular, its own draw, in the library's order. */
function gen_slots_pick(string $siteId, int $n = GEN_SLOTS_SHOWN): array
{
    $pool = array_slice(gen_slots_library(), 0, GEN_SLOTS_POOL);
    usort($pool, fn($a, $b) => crc32("$siteId|{$a['slug']}") <=> crc32("$siteId|{$b['slug']}"));
    $pick = array_slice($pool, 0, $n);
    usort($pick, fn($a, $b) => $a['rank'] <=> $b['rank']);
    return $pick;
}

/**
 * The library's slots in a casino site's game strip (config content.games, the showcase block's game-strip layout).
 * Returns [config, the thumbnail file names it shows]. Sites without the strip, or with an empty library, are unchanged.
 */
function gen_slots_apply(array $cfg, string $siteId): array
{
    if (!isset($cfg['content']['games']['tiles']) || !gen_slots_library()) {
        return [$cfg, []];
    }
    $used = [];
    $tiles = [];
    foreach (gen_slots_pick($siteId) as $g) {
        $file = basename($g['image']);
        $used[] = $file;
        $tiles[] = ['name' => $g['title'], 'studio' => $g['provider'], 'image' => "img/sl-$file"];
    }
    $cfg['content']['games']['tiles'] = $tiles;
    $cfg['content']['games']['library'] = true; // the block words the section for slots (blocks/showcase/variants/game-strip.php)
    return [$cfg, $used];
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
