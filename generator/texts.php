<?php
/**
 * A site's texts, edited by hand (the site's «All texts» page): every copy field of the site — headings, intros, FAQ,
 * buttons, list items, brand texts, page titles — as the generator, the template and the AI text made it, and the
 * user's own wording on top. Stored per site (sites.text_edits): {field path: text}, paths as the AI text uses them
 * (content/home/hero/title, meta/home/description, brand_text/<brand>/verdict). The edits go on top of everything,
 * the AI text included, so writing the text again keeps them; «Reset» gives a field back to the generator.
 * Main language only: the language versions translate the edited text («Translate» on the site's card).
 */

const GEN_TXT_MAX = 5000; // characters in one field

/** The stored edits: [path => text]. */
function gen_txt_edits(?string $raw): array
{
    return array_filter(json_decode((string)$raw, true) ?: [], fn($v, $k) => is_string($v) && is_string($k), ARRAY_FILTER_USE_BOTH);
}

/** The site's edits from the database. */
function gen_txt_edits_of(string $siteId): array
{
    $q = gen_db()->prepare('SELECT text_edits FROM sites WHERE id = ?');
    $q->execute([$siteId]);
    return gen_txt_edits($q->fetchColumn() ?: null);
}

/**
 * The sections each built page shows, from the pages' block markers: [page id => [section => true]], or null when
 * the build has no markers (built before them): then every text is listed.
 */
function gen_txt_shown(string $siteId): ?array
{
    global $GEN_ROOT;
    $out = [];
    $GLOBALS['GEN_TXT_STRINGS'] = [];
    $GLOBALS['GEN_TXT_PAGETEXT'] = '';
    $GLOBALS['GEN_TXT_NAV'] = [];
    foreach (gen_site_page_list($siteId) as $p) {
        $html = @file_get_contents("$GEN_ROOT/dist/generated/$siteId/{$p['file']}");
        if ($html === false || !preg_match('#<script type="application/json" id="sx-devdata">(.*?)</script>#s', $html, $m)) {
            return null;
        }
        $body = preg_replace('#<script\b.*?</script>|<style\b.*?</style>#s', ' ', $html);
        $GLOBALS['GEN_TXT_PAGETEXT'] .= ' ' . html_entity_decode(preg_replace('/<[^>]+>|\s+/', ' ', preg_replace('/\bplaceholder="([^"]*)"/', '> $1 <', $body)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        foreach ((json_decode($m[1], true) ?: [])['items'] ?? [] as $it) {
            if (($it['n'] ?? 1) !== 0) {
                continue;
            }
            if (!isset($it['s'])) {
                return null;
            }
            $out[$p['id']][$it['s']] = true;
            foreach ($it['t'] ?? [] as $k => $v) { // UI strings the block shows
                $GLOBALS['GEN_TXT_STRINGS'][$k][$it['s']] = true;
                if (is_string($v) && !isset($GLOBALS['GEN_TXT_NAV'][$k])) {
                    $GLOBALS['GEN_TXT_NAV'][$k] = $v; // as built: with the user's own label, if any
                }
            }
        }
    }
    return $out ?: null;
}

/** UI strings a site may word its own way: not the legal ones (compliance, age gate). */
function gen_txt_string_ok(string $key): bool
{
    return !preg_match('/^(compliance\.|age_gate\.|disclosure\.|rg\.)/', $key);
}

/**
 * The UI strings the built site shows (menu labels, «Read also», block captions), as editor fields; from the build's
 * block markers (gen_txt_shown). Path strings/<key>; the text as the site's language and product word it.
 */
function gen_txt_string_fields(array $cfg, array $edits): array
{
    global $GEN_ROOT;
    static $all = null;
    $all ??= json_decode(file_get_contents("$GEN_ROOT/i18n/strings.json"), true);
    $loc = $cfg['locale'] ?? 'en';
    $prod = $cfg['product'] ?? null;
    $out = [];
    foreach ($GLOBALS['GEN_TXT_STRINGS'] ?? [] as $k => $secs) {
        if (str_starts_with($k, '@nav.') || str_starts_with($k, '@promo.')) { // a menu label (cfg nav) or an offer's text (promo_text) in the site's own words
            $text = $GLOBALS['GEN_TXT_NAV'][$k] ?? '';
            if ($text === '' || !preg_match('/\pL/u', $text)) {
                continue;
            }
            $rest = substr($k, 7);
            $path = str_starts_with($k, '@nav.') ? 'nav/' . substr($k, 5) : 'promo/' . substr($rest, 0, strrpos($rest, '.')) . '/' . substr($rest, strrpos($rest, '.') + 1);
            if (str_starts_with($k, '@promo.') && !isset($edits[$path]) && !str_contains(preg_replace('/\s+/u', ' ', $GLOBALS['GEN_TXT_PAGETEXT'] ?? ''), preg_replace('/\s+/u', ' ', trim($text)))) {
                continue; // an offer the block knows of but does not show
            }
            $out[] = ['path' => $path, 'group' => 'strings', 'group_label' => '', 'section' => '', 'block' => '', 'field' => [], 'key' => $k,
                'sections' => array_keys($secs), 'text' => $edits[$path] ?? $text, 'original' => $text, 'edited' => isset($edits[$path]), 'template' => false];
            continue;
        }
        $row = ($prod ? $all["$k@$prod"] ?? null : null) ?? $all[$k] ?? null;
        $text = is_array($row) ? ($row[$loc] ?? $row['en'] ?? null) : null;
        if (!is_string($text) || !preg_match('/\pL/u', $text) || !gen_txt_string_ok($k)) {
            continue;
        }
        $parts = array_filter(preg_split('/\{\w+\}/', $text), fn($x) => trim($x) !== ''); // shown on a page (the block may only look it up)
        usort($parts, fn($x, $y) => mb_strlen($y) <=> mb_strlen($x));
        if ($parts && !isset($edits["strings/$k"]) && !str_contains(preg_replace('/\s+/u', ' ', $GLOBALS['GEN_TXT_PAGETEXT'] ?? ''), preg_replace('/\s+/u', ' ', trim($parts[0])))) {
            continue;
        }
        $path = "strings/$k";
        $out[] = ['path' => $path, 'group' => 'strings', 'group_label' => '', 'section' => '', 'block' => '', 'field' => [], 'key' => $k,
            'sections' => array_keys($secs), 'text' => $edits[$path] ?? $text, 'original' => $text, 'edited' => isset($edits[$path]), 'template' => false];
    }
    return $out;
}

/**
 * The site's text fields for the editor: [[path, group, group label, section, label, text, original, edited], …] in
 * page order. $cfg: the site's config without the edits.
 */
function gen_txt_fields(array $site, array $cfg, array $edits): array
{
    require_once __DIR__ . '/content.php';
    $secs = gen_site_sections($site['type']);
    $multi = !isset($secs['']);
    $titles = array_column(gen_site_page_list($site['id']), 'title', 'id');
    $ops = sx_brand_data($GLOBALS['GEN_ROOT'], 'operators.json');
    $shown = gen_txt_shown($site['id']);
    $out = [];
    foreach (gen_copy_fields($cfg, ['content/header/note']) as $path => $text) {
        $p = explode('/', $path);
        if ($p[0] === 'meta' || $p[0] === 'page') { // the page's title and description
            $pid = $p[0] === 'page' ? 'home' : $p[1];
            [$group, $section, $rest] = ["page:$pid", 'SEO', array_slice($p, $p[0] === 'page' ? 1 : 2)];
        } elseif ($p[0] === 'brand_text') {
            [$group, $section, $rest] = ['brand:' . $p[1], '', array_slice($p, 2)];
        } elseif ($p[0] === 'content' && $multi && isset($secs[$p[1]])) {
            [$group, $section, $rest] = ["page:{$p[1]}", $p[2] ?? '', array_slice($p, 3)];
        } elseif ($p[0] === 'content' && !$multi && isset($secs[''][$p[1]])) {
            [$group, $section, $rest] = ['page:home', $p[1], array_slice($p, 2)];
        } else { // header, footer, sticky button, labels: on every page
            [$group, $section, $rest] = ['shared', $p[0] === 'content' ? ($p[1] ?? '') : $p[0], array_slice($p, $p[0] === 'content' ? 2 : 1)];
        }
        if (str_starts_with($group, 'page:')) {
            $pid = substr($group, 5);
            $label = $titles[$pid] ?? ($titles[$multi ? $pid : 'home'] ?? $pid);
            if (!isset($titles[$pid]) && $multi) { // a template for many pages (each brand's review): {item} is the brand
                $label = $pid;
            }
        } elseif (str_starts_with($group, 'brand:')) {
            $bid = substr($group, 6);
            $label = $ops[$bid]['name'] ?? $bid;
        } else {
            $label = '';
        }
        if ($shown !== null && $section !== 'SEO' && $section !== 'cta_label' && $section !== 'site' && !str_starts_with($group, 'brand:')) { // only sections the site shows
            $on = false;
            foreach ($shown as $pid => $secs2) {
                $g = $group === 'shared' ? true : ($group === "page:$pid" || str_starts_with("page:$pid", "$group-"));
                if ($g && isset($secs2[$section])) {
                    $on = true;
                    break;
                }
            }
            if (!$on) {
                continue;
            }
        }
        $block = $section === 'SEO' ? 'seo' : ($secs[$multi ? (str_starts_with($group, 'page:') ? substr($group, 5) : '') : ''][$section] ?? '');
        $out[] = ['path' => $path, 'group' => $group, 'group_label' => $label, 'section' => $section, 'block' => $block, 'field' => $rest,
            'text' => $edits[$path] ?? $text, 'original' => $text, 'edited' => isset($edits[$path]),
            'template' => str_starts_with($group, 'page:') && $multi && !isset($titles[substr($group, 5)])]; // one text for many pages ({item}: each brand or article)
    }
    if ($shown !== null) {
        $out = array_merge($out, gen_txt_string_fields($cfg, $edits));
    }
    if (empty($cfg['brand']) && is_string($cfg['site']['name'] ?? null)) { // a publisher site's own name: logo text, footer, page titles
        $out[] = ['path' => 'site/name', 'group' => 'shared', 'group_label' => '', 'section' => 'site', 'block' => '', 'field' => ['site_name'],
            'text' => $edits['site/name'] ?? $cfg['site']['name'], 'original' => $cfg['site']['name'], 'edited' => isset($edits['site/name']), 'template' => false];
    }
    // pages in the site's order, then the brands, then the shared parts
    $order = array_flip(array_map(fn($pid) => "page:$pid", $multi ? array_keys($secs) : ['home']));
    $rank = fn($g) => $order[$g] ?? (str_starts_with($g, 'brand:') ? 1000 : ($g === 'strings' ? 3000 : 2000));
    usort($out, fn($a, $b) => [$rank($a['group']), $a['group']] <=> [$rank($b['group']), $b['group']]); // stable: fields keep their order inside a group
    return $out;
}

/**
 * Saves the user's wording: $changes [path => text, or null / the generator's text to reset]. Only the site's own
 * text fields can be set. Returns [edits, error or null].
 */
function gen_txt_save(array $site, array $cfg, array $changes): array
{
    $fields = gen_copy_fields($cfg, ['content/header/note']);
    if (gen_txt_shown($site['id']) !== null) {
        foreach (gen_txt_string_fields($cfg, gen_txt_edits($site['text_edits'] ?? null)) as $f) {
            $fields[$f['path']] = $f['original'];
        }
    }
    if (empty($cfg['brand']) && is_string($cfg['site']['name'] ?? null)) {
        $fields['site/name'] = $cfg['site']['name'];
    }
    $edits = gen_txt_edits($site['text_edits'] ?? null);
    foreach ($changes as $path => $text) {
        if (!isset($fields[$path])) {
            return [$edits, 'This site has no such text: ' . $path];
        }
        if ($text === null || trim((string)$text) === '' || $text === $fields[$path]) { // empty or the generator's own: back to the generator
            unset($edits[$path]);
            continue;
        }
        $text = trim(str_replace("\r\n", "\n", (string)$text));
        if (mb_strlen($text) > GEN_TXT_MAX) {
            return [$edits, 'A text is too long (' . GEN_TXT_MAX . ' characters at most).'];
        }
        $edits[$path] = $text;
    }
    return [$edits, null];
}
