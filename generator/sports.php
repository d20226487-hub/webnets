<?php
/**
 * The sports of a project's and a job's sites (below), and the sports library's leagues, edited per market on the Sports page. A market's own lists are in markets/leagues/<market>.json:
 * {sport: [{id, name: {lang: text}}, …]}, the whole list of each sport that was changed, in its order. A library league keeps
 * its id and only the names that differ; an added one has an id "x-…". They are read by lib/sports.php (sx_sport_leagues).
 */

/** What the league editor needs for a sport: its rows, whether the market changed them, and the library's leagues to add. */
function gen_sport_leagues_edit(string $sport, string $market, array $locales): array
{
    $names = [];
    foreach ($locales as $l) {
        foreach (sx_sport_leagues($sport, $l, $market) as $x) {
            $names[$x['id']][$l] = $x['name'];
        }
    }
    $lib = [];
    foreach (sx_sports()[$sport]['leagues'] ?? [] as $x) {
        $n = [];
        foreach ($locales as $l) {
            $n[$l] = sx_sports_name("league:{$x['id']}", $x['name'], $l);
        }
        $lib[] = ['id' => $x['id'], 'names' => $n];
    }
    return ['edited' => isset(sx_market_leagues($market)[$sport]), 'rows' => array_map(fn($id, $n) => ['id' => (string)$id, 'names' => $n], array_keys($names), $names), 'library' => $lib];
}

/** Saves a market's leagues of a sport ([['id' => ?, 'names' => [lang => text]], …]); null: back to the library's list. */
function gen_sport_leagues_save(string $market, string $sport, ?array $rows): void
{
    global $GEN_ROOT;
    $m = preg_match('/^[a-z]{2,8}$/', $market) ? sx_json("$GEN_ROOT/markets/$market.json") : [];
    $s = sx_sports()[$sport] ?? null;
    if (!$m || !$s) {
        throw new InvalidArgumentException('No such market or sport.');
    }
    if (count($rows ?? []) > 60) {
        throw new InvalidArgumentException('At most 60 leagues per sport.');
    }
    $all = sx_market_leagues($market);
    $old = array_column($all[$sport] ?? [], null, 'id');
    $lib = array_column($s['leagues'], null, 'id');
    $out = $seen = $ids = [];
    foreach ($rows ?? [] as $r) {
        $id = (string)($r['id'] ?? '');
        $l = $lib[$id] ?? null;
        $name = array_diff_key($old[$id]['name'] ?? [], array_flip($m['locales'])); // names in languages the form does not show stay
        $first = '';
        foreach ($m['locales'] as $k) {
            $t = is_string($r['names'][$k] ?? null) ? trim(preg_replace('/[\s\p{C}<>]+/u', ' ', $r['names'][$k]) ?? '') : '';
            if (mb_strlen($t) > 80) {
                throw new InvalidArgumentException('A league name is at most 80 characters.');
            }
            if ($t !== '' && (!$l || $t !== sx_sports_name("league:$id", $l['name'], $k))) {
                $name[$k] = $t;
            }
            $first = $first !== '' ? $first : $t;
        }
        if (!$l && $first === '') {
            throw new InvalidArgumentException('Give every league a name.');
        }
        if (!$l && !preg_match('/^x-[a-f0-9]{8}$/', $id)) {
            $id = 'x-' . bin2hex(random_bytes(4));
        }
        $key = mb_strtolower($first !== '' ? $first : sx_sports_name("league:$id", $l['name'], $m['locales'][0]));
        if (isset($seen[$key]) || isset($ids[$id])) {
            throw new InvalidArgumentException('A league is in the list twice.');
        }
        $seen[$key] = $ids[$id] = true;
        $out[] = ['id' => $id] + ($name ? ['name' => $name] : []);
    }
    unset($all[$sport]);
    if ($rows !== null && $out !== array_map(fn($x) => ['id' => $x['id']], sx_library_leagues($sport, $market))) {
        $all[$sport] = $out;
    }
    $f = "$GEN_ROOT/markets/leagues/$market.json";
    if (!$all) {
        is_file($f) && unlink($f);
        return;
    }
    gen_mkdir(dirname($f));
    $tmp = "$f.tmp";
    if (file_put_contents($tmp, json_encode($all, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n") === false || !rename($tmp, $f)) {
        throw new RuntimeException('The leagues could not be saved: the markets folder is not writable.');
    }
}

/* ---------------------------------------------------------------- the sports of a project's or job's sites */

/**
 * Which sports the betting sections of a site show. Set in the project (info "sports"), and a job may have its own (spec "sports"):
 * - pins: on every site, first, in this order;
 * - fill: other sports are added until there are «count», drawn per site from the market's most popular ones (GEN_SPORTS_POOL),
 *   the more popular the likelier and the earlier. Off: only the pinned ones.
 * A site's draw comes from its id, so it stays the same on every rebuild.
 */
const GEN_SPORTS_DEFAULT = ['pins' => [], 'fill' => true, 'count' => 8];
const GEN_SPORTS_POOL = 12;
const GEN_SPORTS_MIN = 3; // the fewest sports a site shows when others are added

/** Sport settings as saved: known sports, each once; null when none were given. */
function gen_sports_clean($in): ?array
{
    if (!is_array($in) || !$in) {
        return null;
    }
    $pins = array_values(array_unique(array_filter((array)($in['pins'] ?? []), fn($s) => is_string($s) && isset(sx_sports()[$s]))));
    $fill = !array_key_exists('fill', $in) || !empty($in['fill']) || !$pins; // no pinned sport: the others have to come from somewhere
    return ['pins' => $pins, 'fill' => $fill, 'count' => max(GEN_SPORTS_MIN, count($pins), min(count(sx_sports()), (int)($in['count'] ?? GEN_SPORTS_DEFAULT['count'])))];
}

/** The sports of one site ($seed: its id) in a market, by the settings: ids, the pinned ones first. */
function gen_sports_draw(array $set, string $market, string $seed): array
{
    $pins = $set['pins'];
    $need = $set['fill'] ? $set['count'] - count($pins) : 0;
    if ($need < 1) {
        return $pins;
    }
    $rest = array_values(array_diff(array_keys(sx_sports($market)), $pins));
    $key = [];
    foreach (array_slice($rest, 0, max(GEN_SPORTS_POOL - count($pins), $need)) as $rank => $id) { // a weighted draw: the smallest keys win
        $u = (hexdec(substr(md5("$seed|$id"), 0, 12)) + 1) / (2 ** 48 + 1);
        $key[$id] = -log($u) * ($rank + 2);
    }
    asort($key);
    $pick = array_slice(array_keys($key), 0, $need);
    $at = [];
    foreach ($pick as $id) { // shown roughly by popularity: a few places up or down, so sites differ but a rare sport does not lead
        $at[$id] = array_search($id, $rest, true) + hexdec(substr(md5("$seed|at|$id"), 0, 4)) / 65536 * 4;
    }
    asort($at);
    return array_merge($pins, array_keys($at));
}

/** A job's sport settings: its own, else its project's, else the defaults. */
function gen_job_sports(PDO $db, int $jobId): array
{
    $q = $db->prepare('SELECT j.spec, p.info FROM jobs j JOIN projects p ON p.id = j.project_id WHERE j.id = ?');
    $q->execute([$jobId]);
    $r = $q->fetch() ?: [];
    $q->closeCursor();
    return gen_sports_clean(json_decode((string)($r['spec'] ?? ''), true)['sports'] ?? null)
        ?? gen_sports_clean(json_decode((string)($r['info'] ?? ''), true)['sports'] ?? null) ?? GEN_SPORTS_DEFAULT;
}

/** The sports of a site's config (cfg "sports"); [] when the market, its brand or its product option has no sports betting. */
function gen_site_sports(PDO $db, array $site, array $cfg, array $choice): array
{
    global $GEN_ROOT;
    $brand = empty($cfg['publisher']) ? ($cfg['brand'] ?? null) : null;
    $offers = $brand ? (sx_brand_data($GEN_ROOT, 'operators.json')[$brand]['verticals'] ?? ['sports']) : ['sports'];
    if (empty(sx_json("$GEN_ROOT/markets/{$cfg['market']}.json")['verticals']['sports']) || !in_array('sports', $offers, true) || ($choice['product'] ?? '') === 'casino') {
        return [];
    }
    return gen_sports_draw(gen_job_sports($db, (int)$site['job_id']), $cfg['market'], $site['id']);
}

/** What the settings form needs: the sports in a market's order, named in the generator's language, with their icons. */
function gen_sports_form(string $market, string $lang): array
{
    $out = [];
    foreach (sx_sports($market) as $id => $s) {
        $out[] = ['id' => $id, 'name' => sx_sport_name($id, $lang, $market), 'icon' => sx_sport_glyph($id)];
    }
    return $out;
}

/* ---------------------------------------------------------------- the sports in a site's betting sections */

/**
 * The designs of the sports section (blocks/showcase/variants/sport-*.php). A job's sites take turns through them, in this
 * order: neighbours look different. A site's home and betting page show two different ones.
 */
const GEN_SPORT_DESIGNS = ['sport-tiles', 'sport-index', 'sport-split', 'sport-tabs', 'sport-mosaic', 'sport-icons', 'sport-rail', 'sport-rows'];

/** The betting sections of a type: [[page id ('' on one-page types), section id], …]: showcase sections other than the slots'. */
function gen_sports_places(array $cfg, string $type): array
{
    require_once __DIR__ . '/content.php';
    $out = [];
    foreach (gen_site_sections($type) as $pid => $secs) {
        foreach ($secs as $sid => $block) {
            $c = $pid === '' ? ($cfg['content'][$sid] ?? []) : ($cfg['content'][$pid][$sid] ?? []);
            if ($block === 'showcase' && $sid !== 'games' && empty($c['tiles'])) {
                $out[] = [(string)$pid, $sid];
            }
        }
    }
    return $out;
}

/** The section's wording number $w («<caption>-<title>-<note>») in a language: [eyebrow, title, note]. */
function gen_sports_words(string $w, string $lang): array
{
    global $GEN_ROOT;
    $s = sx_strings($GEN_ROOT);
    [$a, $b, $c] = explode('-', $w);
    $of = fn(string $k) => sx_lang_of($s["showcase.sports_$k"] ?? [], $lang) ?? $s["showcase.sports_$k"]['en'] ?? '';
    return ['eyebrow' => $of("eyebrow_$a"), 'title' => $of("title_$b"), 'note' => $of("note_$c")];
}

/**
 * Fills a site's betting sections with its sports (cfg "sports"), in place of the template's sample matches: a picture per
 * sport, a design and a wording of its own. $k: the site's place in the job. Texts are ordinary section texts: the AI,
 * the user's wording and the translations go on top.
 */
function gen_sports_apply(array $cfg, string $siteId, string $type, int $k): array
{
    if (empty($cfg['sports'])) {
        return $cfg;
    }
    $n = count($cfg['sports']);
    $designs = array_values(array_filter(GEN_SPORT_DESIGNS, fn($d) => $n < 3 ? in_array($d, ['sport-split', 'sport-mosaic', 'sport-rows'], true)
        : $n <= 10 || !in_array($d, ['sport-split', 'sport-rows'], true))); // one or two sports: designs with room for them; many: no endless lists
    $h = fn(string $what) => hexdec(substr(md5("$siteId|sports|$what"), 0, 6));
    foreach (gen_sports_places($cfg, $type) as $i => [$pid, $sid]) {
        if ($pid !== '' && $pid !== 'home' && !isset($cfg['content'][$pid])) { // a page this site does not have
            continue;
        }
        $design = $designs[($k + ($pid === '' ? 0 : 3 + 4 * $i)) % count($designs)];
        $title = in_array($design, ['sport-split', 'sport-index', 'sport-rows'], true) ? [1, 2, 3, 5] : [1, 2, 3, 4, 5]; // «Choose your sport»: where there is something to press
        $w = ($h("$pid|e") % 3 + 1) . '-' . $title[$h("$pid|t") % count($title)] . '-' . ($h("$pid|n") % 3 + 1);
        $sports = [];
        foreach ($cfg['sports'] as $id) {
            $pics = array_keys(sx_sport_pictures($id));
            $sports[] = ['id' => $id] + ($pics ? ['picture' => $pics[$h("$pid|$id") % count($pics)]] : []);
        }
        $c = gen_sports_words($w, $cfg['locale']) + ['wording' => $w, 'sports' => $sports];
        if ($pid === '') {
            $cfg['content'][$sid] = $c;
            $cfg['sections'][$sid] = true;
            $cfg['variants'][$sid] = $design;
        } else {
            $cfg['content'][$pid][$sid] = $c;
            $cfg['sections'][$pid][$sid] = true;
            $cfg['variants'][$pid][$sid] = $design;
        }
    }
    return $cfg;
}

/** The sports sections of a config: [path in the config => section], e.g. "content/home/markets". */
function gen_sports_sections(array $cfg): array
{
    $out = [];
    foreach ($cfg['content'] ?? [] as $a => $x) {
        if (!empty($x['sports']) && !empty($x['wording'])) {
            $out["content/$a"] = $x;
        }
        foreach (is_array($x) ? $x : [] as $b => $y) {
            if (is_array($y) && !empty($y['sports']) && !empty($y['wording'])) {
                $out["content/$a/$b"] = $y;
            }
        }
    }
    return $out;
}

/** AI text written while a section showed sample matches does not fit the sports: it is left out. */
function gen_sports_ai(array $cfg, array $ai): array
{
    foreach (array_keys(gen_sports_sections($cfg)) as $path) {
        $mine = array_filter(array_keys($ai['fields'] ?? []), fn($p) => str_starts_with($p, "$path/"));
        if (preg_grep('#^' . preg_quote($path, '#') . '/(rows|tabs|columns)/#', $mine)) {
            $ai['fields'] = array_diff_key($ai['fields'], array_flip($mine));
        }
    }
    return $ai;
}

/**
 * The library's wording of the sports sections in another language of the site, where the main language still shows the
 * library's. Returns [the config without those texts (nothing left to translate there), [path => [key => text]]].
 */
function gen_sports_lang(array $cfg, string $lang): array
{
    $set = [];
    foreach (gen_sports_sections($cfg) as $path => $c) {
        $to = gen_sports_words($c['wording'], $lang);
        foreach (gen_sports_words($c['wording'], $cfg['locale']) as $k => $text) {
            if (($c[$k] ?? null) === $text) {
                $set[$path][$k] = $to[$k];
            }
        }
    }
    return [gen_sports_put($cfg, array_map(fn($x) => array_fill_keys(array_keys($x), ''), $set)), $set];
}

/** Writes texts into sections: $set = [path => [key => text]]. */
function gen_sports_put(array $cfg, array $set): array
{
    foreach ($set as $path => $texts) {
        $ref = &$cfg;
        foreach (explode('/', $path) as $k) {
            $ref = &$ref[$k];
        }
        $ref = array_merge($ref, $texts);
        unset($ref);
    }
    return $cfg;
}
