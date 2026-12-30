<?php
/**
 * The sports library (brands/sports/): the sports of betting sections, with their names, icons, pictures, leagues and bet types.
 * library.json and pictures.json: see their «_note»; icons.json is drawn by build/sports-icons.py, img/ is filled by build/sports-pictures.py. Names in languages added in the generator
 * come from i18n/added/<code>.json: "sport:<id>", "league:<id>" and "bet:<id>" (lib/langdata.php).
 */

function sx_sports_data(): array
{
    static $d = null;
    return $d ??= json_decode((string)@file_get_contents(dirname(__DIR__) . '/brands/sports/library.json'), true) ?: ['order' => [], 'names_in' => [], 'bets' => [], 'sports' => []];
}

/** The sports by id, in a market's order: its most popular first, then the default order. */
function sx_sports(string $market = ''): array
{
    $d = sx_sports_data();
    $all = array_column($d['sports'], null, 'id');
    $ids = array_unique(array_merge($d['order'][strtolower($market)] ?? [], $d['order']['default'] ?? [], array_keys($all)));
    return array_replace(array_flip(array_filter($ids, fn($id) => isset($all[$id]))), $all);
}

/** A name in a language: a translation, else the library's, else Russian for Kazakh, else English. */
function sx_sports_name(string $id, array $map, string $lang): string
{
    return sx_lang_text($id, $lang) ?? sx_lang_of($map, $lang) ?? (sx_lang_base($lang) === 'kk' ? ($map['ru'] ?? null) : null) ?? $map['en'] ?? '';
}

/** A sport's name; a market may call it differently in its own language (football is «Soccer» in Australia). */
function sx_sport_name(string $sport, string $lang, string $market = ''): string
{
    $s = sx_sports()[$sport] ?? null;
    if (!$s) {
        return $sport;
    }
    $own = sx_sports_data()['names_in'][strtolower($market)][$sport] ?? [];
    return sx_lang_of($own, $lang) ?? sx_sports_name("sport:$sport", $s['name'], $lang);
}

/** A market's own league lists, from the generator's Sports page (generator/sports.php): [sport => [['id', 'name' => [lang => text]], …]]. */
function sx_market_leagues(string $market): array
{
    $f = dirname(__DIR__) . '/markets/leagues/' . strtolower($market) . '.json';
    return preg_match('/^[a-z]{2,8}$/i', $market) && is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
}

/** The library's leagues for a market: its own first, then the ones shown everywhere. */
function sx_library_leagues(string $sport, string $market = ''): array
{
    $all = sx_sports()[$sport]['leagues'] ?? [];
    $own = fn($l) => in_array(strtolower($market), $l['markets'] ?? [], true);
    return array_merge(array_values(array_filter($all, $own)), array_values(array_filter($all, fn($l) => !empty($l['world']) && !$own($l))));
}

/**
 * A sport's leagues for a market: [['id', 'name', 'local' => the market's own], …]: the list edited for this market, else the library's.
 */
function sx_sport_leagues(string $sport, string $lang, string $market = '', int $max = 0): array
{
    $lib = array_column(sx_sports()[$sport]['leagues'] ?? [], null, 'id');
    $out = [];
    foreach (sx_market_leagues($market)[$sport] ?? sx_library_leagues($sport, $market) as $x) {
        $l = $lib[$x['id']] ?? null;
        $own = isset($x['markets']) || isset($x['world']) ? [] : ($x['name'] ?? []); // the names given in this market
        if ($l || $own) {
            $out[] = ['id' => $x['id'], 'name' => sx_lang_of($own, $lang) ?? ($l ? sx_sports_name("league:{$x['id']}", $l['name'], $lang) : ($own['en'] ?? reset($own))),
                'local' => !$l || in_array(strtolower($market), $l['markets'] ?? [], true)];
        }
    }
    return $max ? array_slice($out, 0, $max) : $out;
}

/** A sport's bet types, the main one first: [id => name]. */
function sx_sport_bets(string $sport, string $lang): array
{
    $out = [];
    foreach (sx_sports()[$sport]['bets'] ?? [] as $b) {
        $out[$b] = sx_sports_name("bet:$b", sx_sports_data()['bets'][$b] ?? [], $lang);
    }
    return $out;
}

/**
 * A sport's pictures, all or of one kind (equipment, venue, player): [name => ['kind', 'about', 'focus' => [x %, y %] (for object-position)]].
 * The files are img/<name>.webp (1248 × 832) and img/<name>-s.webp (624 × 416): screenshots, made by build/sports-pictures.py.
 */
function sx_sport_pictures(string $sport, string $kind = ''): array
{
    static $all = null;
    $all ??= json_decode((string)@file_get_contents(dirname(__DIR__) . '/brands/sports/pictures.json'), true)['pictures'] ?? [];
    return array_filter($all, fn($p, $name) => preg_replace('/-\d+$/', '', $name) === $sport && ($kind === '' || $p['kind'] === $kind) && sx_sport_picture_file($name), ARRAY_FILTER_USE_BOTH);
}

/** The file of a sport's picture; $small: the half-size one. */
function sx_sport_picture_file(string $name, bool $small = false): ?string
{
    $f = dirname(__DIR__) . "/brands/sports/img/$name" . ($small ? '-s' : '') . '.webp';
    return preg_match('/^[a-z0-9-]+$/', $name) && is_file($f) ? $f : null;
}

/** A sport's icon as SVG content, in one of the icon families (SX_ICON_FAMILIES). */
function sx_sport_glyph(string $sport, string $family = 'outline'): string
{
    static $icons = null;
    $icons ??= json_decode((string)@file_get_contents(dirname(__DIR__) . '/brands/sports/icons.json'), true) ?: [];
    $i = $icons[$sport] ?? null;
    if (!$i) {
        return '';
    }
    if ($family === 'filled') {
        return '<g fill="currentColor" stroke="none"><path fill-rule="evenodd" d="' . $i['solid'] . '"/></g>';
    }
    $soft = $family === 'rounded';
    return '<g fill="none" stroke="currentColor" stroke-width="' . ($soft ? '1.9' : '1.4') . '" stroke-linecap="round" stroke-linejoin="round">'
        . ($i['body'] !== '' ? '<path d="' . $i['body'] . '"' . ($soft ? ' fill="currentColor" fill-opacity=".18"' : '') . '/>' : '')
        . ($i['line'] !== '' ? '<path d="' . $i['line'] . '"/>' : '')
        . ($i['dot'] !== '' ? '<path d="' . $i['dot'] . '" fill="currentColor" stroke="none"/>' : '') . '</g>';
}

/** A sport's icon on a page, in the site's icon family (like sx_icon). */
function sx_sport_icon(string $sport): string
{
    return sx_use('sp-' . $sport, fn() => '<svg viewBox="0 0 24 24">' . sx_sport_glyph($sport, SX::$ctx['icons'] ?? 'outline') . '</svg>', cls('icon'));
}

/* ---------------------------------------------------------------- the sport designs of the showcase section (blocks/showcase/variants/sport-*.php) */

/**
 * The sports a section shows ($props['sports']: [['id', 'picture'], …]), ready to draw in the site's language and market:
 * [['id', 'name', 'leagues' => [name, …], 'bets' => [name, …], 'picture' => name or '', 'focus' => 'x% y%'], …].
 */
function sx_sport_cards(array $props, int $leagues = 4, int $bets = 4): array
{
    $lang = SX::$ctx['locale'];
    $market = (string)(SX::$ctx['market']['id'] ?? '');
    $out = [];
    foreach ($props['sports'] ?? [] as $s) {
        $id = (string)($s['id'] ?? '');
        if (!isset(sx_sports()[$id])) {
            continue;
        }
        $pic = sx_sport_pictures($id)[$s['picture'] ?? ''] ?? null;
        $out[] = ['id' => $id, 'name' => sx_sport_name($id, $lang, $market), 'leagues' => array_column(sx_sport_leagues($id, $lang, $market, $leagues), 'name'),
            'bets' => array_slice(array_values(sx_sport_bets($id, $lang)), 0, $bets), 'picture' => $pic ? $s['picture'] : '', 'focus' => $pic ? "{$pic['focus'][0]}% {$pic['focus'][1]}%" : ''];
    }
    return $out;
}

/** A sport's picture; with $sizes the full-size file is offered too, for pictures shown large. The files get into the site's img/ folder after the build (sx_sport_files_copy). */
function sx_sport_img(array $card, string $sizes = ''): string
{
    if ($card['picture'] === '') {
        return '';
    }
    $u = "img/sp-{$card['picture']}";
    return '<img src="' . e("$u-s.webp") . '"' . ($sizes !== '' ? ' srcset="' . e("$u-s.webp 624w, $u.webp 1248w") . '" sizes="' . e($sizes) . '"' : '')
        . ' alt="' . e($card['name']) . '" width="624" height="416" loading="lazy" decoding="async" style="object-position:' . e($card['focus']) . '">';
}

/** The attributes of a link to the product: the address of the site's main button. */
function sx_sport_link(): string
{
    $go = (string)(!empty(SX::$ctx['cta_brand']) ? (sx_casino(SX::$ctx['cta_brand'])['link'] ?? '#go') : (SX::$ctx['links']['go'] ?? '#go'));
    return 'href="' . sx_url($go) . '" data-cta="sports"' . (sx_is_out_link($go) ? ' rel="noopener" target="_blank"' : '');
}

/** Widths of $n tiles in a 12-column grid, so every row is full: rows of up to $max tiles, as even as possible (7 → 4 and 3). */
function sx_full_rows(int $n, int $max = 4): array
{
    $rows = max(1, (int)ceil($n / $max));
    $out = [];
    for ($r = 0; $r < $rows; $r++) {
        $k = intdiv($n, $rows) + ($r < $n % $rows ? 1 : 0);
        $out = array_merge($out, array_fill(0, $k, intdiv(12, max(1, $k))));
    }
    return $out;
}

/** After a build: the sport pictures the pages in $dir show, in its img/ folder as sp-<name>.webp; ones no page shows are removed. */
function sx_sport_files_copy(string $dir): void
{
    $used = [];
    foreach (array_merge(glob("$dir/*.html") ?: [], glob("$dir/*/*.html") ?: []) as $f) {
        preg_match_all('#\bimg/(sp-([a-z0-9-]+)\.webp)#', (string)file_get_contents($f), $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $used[$x[1]] = $x[2];
        }
    }
    foreach (glob("$dir/img/sp-*.webp") ?: [] as $old) {
        if (!isset($used[basename($old)])) {
            @unlink($old);
        }
    }
    foreach ($used as $file => $name) {
        $src = dirname(__DIR__) . "/brands/sports/img/$name.webp";
        if (is_file($src)) {
            @mkdir("$dir/img", 0777, true);
            copy($src, "$dir/img/$file");
        }
    }
}
