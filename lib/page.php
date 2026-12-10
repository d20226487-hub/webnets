<?php
/**
 * Whole-site rendering shared by the static builder (build/build.php) and the WordPress page
 * template (wp/sx-page-template.php): site config -> context -> blueprint (if "type") -> HTML.
 */

require_once __DIR__ . '/site.php';
require_once __DIR__ . '/blueprint.php';
require_once __DIR__ . '/dialect.php';
require_once __DIR__ . '/nocomments.php';
require_once __DIR__ . '/langs.php';

/**
 * Render every page of a site config.
 * Returns a list of ['id', 'slug', 'file', 'html', 'warnings', 'summary', 'prefix'] plus, for multi-page
 * sites with site.url, 'asset' entries for sitemap.xml and robots.txt.
 * Multi-page sites (blueprint "pages") also run sx_site_checks(), which throws on broken internal links.
 */
function sx_build_site(array $cfg, string $root): array
{
    $bp = isset($cfg['type']) ? sx_blueprint($cfg['type'], $root) : [];
    $cfg += $bp['defaults'] ?? []; // e.g. promo pages: cta_label = "Claim offer"
    [$ctx, $preset, $warn] = sx_site_context($cfg, $root);
    sx_context($ctx);
    $ctx['dialect'] = sx_dialect_resolve($cfg['dialect'] ?? true); // seeded code dialect (lib/dialect.php); "dialect": false = off
    $ctx['icons'] = $cfg['icons'] ?? sx_pick(SX_ICON_FAMILIES, 'icons'); // icon family (sx_icon)
    $ctx['compliance_footer'] = $cfg['variants']['compliance'] ?? null; // footer compliance layout pin (panel / cards)
    $ctx['impl'] = is_string($cfg['impl'] ?? null) ? ['*' => $cfg['impl']] : ($cfg['impl'] ?? []); // block implementations (sx_impl_file)
    if (!in_array($ctx['icons'], SX_ICON_FAMILIES, true)) {
        throw new RuntimeException('icons must be one of: ' . implode(', ', SX_ICON_FAMILIES) . '.');
    }

    $summary = null;
    $map = null;
    SX::$trace = [];
    SX::$once = []; // caches (catalog, reviews, articles, brand data) belong to one site; several sites may build in one process
    $style = $cfg['urls'] ?? 'pretty';
    if ($bp) {
        SX::$warnings = [];
        sx_context($ctx);
        $verticals = sx_bp_verticals($bp, $cfg);
        foreach ($verticals as $v) {
            if (empty($ctx['market']['verticals'][$v])) {
                sx_legal_block("Site type '{$cfg['type']}' needs the '$v' vertical, which market '{$ctx['market']['id']}' does not allow. "
                    . 'This is a legal block, not a setting: use another site type there.');
            }
        }
        if (!empty($bp['compares_brands'])) {
            // "product" (casino / sports / both) picks the criteria and what "live" means; no product = the blueprint default
            $prod = isset($cfg['product']) ? $bp['products'][$cfg['product']] : [];
            $ctx['product'] = $cfg['product'] ?? null;
            $ctx['criteria'] = $prod['criteria'] ?? $bp['criteria'];
            $ctx['crit_alias'] = $prod['alias'] ?? [];
            $ctx['crit_composite'] = $bp['composite'] ?? [];
            $ctx['fact_cols'] = $prod['facts'] ?? $bp['facts'] ?? ['payouts', 'live', 'games', 'support'];
            sx_context($ctx);
            sx_casinos_gate($verticals); // throws when a brand cannot be listed
        }
        if (!empty($bp['requires_reviews'])) {
            $ctx['sample_reviews'] = sx_reviews_gate($cfg); // throws if seeded reviews would ship outside a demo
            $ctx['sample_notice'] = $ctx['sample_reviews'] ? 'reviews.sample_banner' : null;
        }
        if (!empty($bp['articles'])) {
            $ctx['articles_dir'] = $cfg['articles'] ?? null;
            sx_context($ctx);
            $ctx['sample_notice'] = sx_articles_gate($cfg) ? 'news.sample_banner' : null; // throws on unlabelled paid content
        }
        if (isset($bp['pages'])) {
            if (!in_array($style, ['pretty', 'files'], true)) {
                throw new RuntimeException("urls must be 'pretty' or 'files', not '$style'.");
            }
            [$pages, $summary, $map] = sx_expand_site($cfg, $root);
            $ctx += ['pages' => $map, 'urls' => $style, 'base' => $cfg['base'] ?? '/'];
            if (!empty($bp['compares_brands'])) {
                // Generic CTAs go to the top brand for the angle; review pages override with their own brand.
                $ctx['rank_by'] = $bp['angles'][$summary['angle']]['rank_by'] ?? null;
                $ctx['cta_brand'] = !empty($ctx['promote']) ? $ctx['featured'] : sx_casino_rank(sx_crit($ctx['rank_by']))[0]; // the promoted brand, else the top one
            }
            if (empty($ctx['site']['url'])) {
                SX::$warnings[] = 'site.url is required on multi-page sites (canonical links, sitemap).';
            }
            $cfg['pages'] = $pages;
        } else {
            [$page, $summary] = sx_expand_blueprint($cfg, $root);
            if (!empty($bp['compares_brands'])) { // one-page brand comparisons: generic CTAs go to the top brand for the angle
                $ctx['rank_by'] = $bp['angles'][$summary['angle']]['rank_by'] ?? null;
                $ctx['cta_brand'] = !empty($ctx['promote']) ? $ctx['featured'] : sx_casino_rank(sx_crit($ctx['rank_by']))[0]; // the promoted brand, else the top one
            }
            $cfg['pages'] = [$page];
        }
        $warn = array_merge($warn, SX::$warnings);
    }

    $out = [];
    foreach ($cfg['pages'] as $i => $page) {
        // Site-level warnings are reported once (on the first page) for multi-page sites.
        SX::$warnings = $map && $i > 0 ? [] : $warn;
        SX::$jsonld = [];
        sx_context(array_merge($ctx, $map ? ['page_id' => $page['id']] : [], array_key_exists('cta_brand', $page) && $page['item'] !== null ? ['cta_brand' => $page['cta_brand']] : [], $page['ctx'] ?? []));
        sx_reset_used();
        $html = sx_dialect_apply(sx_money_apply(sx_age_apply(sx_drop_gone_links(sx_strip_comments(sx_render_page($page, $preset, $ctx))), (int)($ctx['market']['min_age'] ?? 18)), $ctx['market']), $ctx['dialect'], $ctx['prefix']);
        $out[] = [
            'id' => $page['id'] ?? null,
            'slug' => $page['slug'] ?? 'index',
            'file' => $map ? sx_page_file($map[$page['id']], $style) : ($page['slug'] ?? 'index') . '.html',
            'html' => $html,
            'warnings' => array_values(array_unique(SX::$warnings)),
            'summary' => $summary,
            'prefix' => $ctx['prefix'],
            'dialect' => $ctx['dialect'],
            'weights' => SX::$weights,
            'jsonld' => SX::$jsonld,
            'dev' => SX::$dev,
            // review links: what the AI brief needs to know about the site and its market
            'brief' => !empty($ctx['devspec']) ? ['type' => $cfg['type'] ?? '', 'angle' => $summary['angle'] ?? '', 'site' => $ctx['site']['name'] ?? '',
                'url' => $ctx['site']['url'] ?? '', 'brand' => $ctx['brand']['name'] ?? '', 'locale' => $ctx['locale'], 'market' => $ctx['market'], 'licence' => $ctx['licence'] ?? []] : null,
            'title' => $page['title'] ?? $ctx['site']['name'],
        ];
    }
    if ($icon = sx_site_icon()['svg']) { // the favicon (sx_site_icon), written next to the pages
        $out[] = ['id' => null, 'slug' => 'favicon.svg', 'file' => 'favicon.svg', 'html' => $icon, 'warnings' => [], 'summary' => null, 'prefix' => $ctx['prefix'], 'asset' => true];
    }
    if ($map) {
        sx_site_checks($out, $style, $ctx['base'], $bp['cta_check'] ?? true);
        foreach (sx_sitemap() ?? [] as $file => $body) {
            $out[] = ['id' => null, 'slug' => $file, 'file' => $file, 'html' => $body, 'warnings' => [], 'summary' => null, 'prefix' => $ctx['prefix'], 'asset' => true];
        }
    }
    return $out;
}

/** One page as a complete HTML document. Blocks are placed by their block.json role. */
/**
 * The sidebar's content ("nav_style": "sidebar"), or [] for other sites: multi-page sites list their pages; one-page
 * sites list the brand's sections, each a tracked link to the brand (the one CTA destination), with the CTA.
 * Returns ['title' => string, 'items' => [['label', 'url', 'current', 'cta']], 'cta' => bool].
 */
function sx_side_menu(): array
{
    $ctx = SX::$ctx;
    if (($ctx['nav_style'] ?? 'top') !== 'sidebar') {
        return [];
    }
    if (sx_pages()) {
        return ['title' => t('sidenav.title'), 'cta' => false, 'items' => array_map(fn($it) => ['label' => $it['label'], 'url' => $it['url'], 'current' => !empty($it['current']), 'cta' => false], sx_page_nav())];
    }
    if (!empty($ctx['criteria']) && function_exists('sx_casino_rank')) { // a one-page brand comparison: the ranked brands, each to its own site
        $items = [];
        foreach (array_slice(sx_casino_rank(sx_crit($ctx['rank_by'] ?? null)), 0, 6) as $n => $bid) {
            $b = sx_casino($bid);
            $items[] = ['label' => ($n + 1) . '. ' . $b['name'], 'url' => $b['link'], 'current' => false, 'cta' => true];
        }
        return ['title' => t('sidenav.top'), 'cta' => true, 'items' => $items];
    }
    $keys = [];
    foreach ($ctx['brand']['verticals'] ?? [] as $v) {
        $gate = $v === 'live-casino' ? 'casino' : ($v === 'live' ? 'sports' : $v);
        if (in_array($v, ['sports', 'live', 'casino'], true) && !empty($ctx['market']['verticals'][$gate])) {
            $keys[] = "nav.$v";
        }
    }
    $href = $ctx['links']['go'] ?? '#go';
    return ['title' => t('sidenav.links'), 'cta' => true, 'items' => array_map(fn($k) => ['label' => t($k), 'url' => $href, 'current' => false, 'cta' => true],
        array_merge($keys, ['nav.promotions', 'nav.app', 'nav.payments']))];
}

/** The sidebar's items as <li> links; tracked brand links carry data-cta and the sponsored rel. */
function sx_side_menu_items(array $side, string $pos = 'sidenav'): string
{
    $out = '';
    foreach ($side['items'] as $it) {
        $ext = $it['cta'] && sx_is_out_link((string)$it['url']) ? ' rel="nofollow sponsored noopener" target="_blank"' : '';
        $out .= '<li><a href="' . sx_url($it['url']) . '"' . ($it['current'] ? ' aria-current="page"' : '') . ($it['cta'] ? ' data-cta="' . e($pos) . '"' : '') . $ext . '><span>' . e($it['label']) . '</span>' . sx_icon('chevron') . '</a></li>';
    }
    return $out;
}

function sx_render_page(array $page, array $preset, array $ctx): string
{
    if (!empty($page['lead'])) {
        SX::$ctx['lead_types'] = $page['lead'];
    }
    $slots = ['top' => '', 'header' => '', 'main' => '', 'footer' => '', 'overlay' => ''];
    $blockBytes = [];
    $roles = [];
    foreach ($page['blocks'] as $b) {
        $role = sx_block_meta($b['block'])['block']['sx']['role'] ?? 'content';
        $props = $b['props'] ?? [];
        if ($b['block'] === 'compliance-bar' && in_array($props['variant'] ?? '', ['strip', 'ribbon'], true)) { // top-of-page layouts
            $role = 'top';
        }
        $roles[] = $role;
        if ($b['block'] === 'footer') {
            $roles[] = 'compliance'; // the footer always embeds the compliance panel
        }
        $slot = ['top' => 'top', 'header' => 'header', 'footer' => 'footer', 'age-gate' => 'overlay', 'sticky' => 'overlay'][$role] ?? 'main';
        $devAt = count(SX::$dev);
        $html = sx_block($b['block'], $props);
        if (isset($b['sec'], SX::$dev[$devAt]) && !empty(SX::$ctx['devspec'])) { // which content section the block shows (generated sites' text pencils)
            SX::$dev[$devAt]['s'] = $b['sec'];
            if ($b['block'] === 'header') {
                $headerDev = $devAt;
            }
        }
        $blockBytes[] = ['block' => $b['block'], 'variant' => $props['variant'] ?? '', 'bytes' => strlen($html)];
        $slots[$slot] .= $html;
    }

    foreach ($ctx['market']['compliance']['required_blocks'] as $req) {
        $role = $req === 'compliance-bar' ? 'compliance' : $req;
        if (!in_array($role, $roles, true)) {
            SX::$warnings[] = "Page '" . ($page['slug'] ?? 'index') . "' had no $req; added automatically.";
            if ($req === 'age-gate') {
                $slots['overlay'] .= sx_block('age-gate');
            } else {
                $slots['footer'] .= '<div class="' . cls('container') . '">' . sx_block('compliance-bar', ['variant' => 'panel']) . '</div>';
            }
        }
    }

    $aside = '';
    $bodyClass = '';
    SX::$devTop = $headerDev ?? null; // the sidebar's labels go with the header's text pencil
    $side = sx_side_menu();
    SX::$devTop = null;
    if ($side) { // sidebar layout: a sticky list beside the content (left, or right with nav_side); on phones the header's menu holds it
        SX::$used['_sidenav'] = 1;
        $cta = $side['cta'] ? sx_cta('sidenav', cx('btn', ['btn', null, 'primary'], ['sidenav', 'cta'])) : '';
        $inline = !empty($ctx['menu']['skip']) && !sx_pages(); // no phone menu: the sidebar shows under the content on phones
        // the page stays flat (header, aside, main, footer): the body's own grid puts the aside beside the main
        $bodyClass = cls('sidenav', 'page') . ($ctx['nav_side'] === 'right' ? ' ' . cls('sidenav', 'page', 'right') : '') . ($inline ? ' ' . cls('sidenav', 'page', 'inline') : '');
        $aside = '<aside class="' . cx('sidenav', ['sidenav', null, $ctx['sidebar_look'] ?? 'panel']) . '"><p class="' . cls('sidenav', 'title') . '">' . e($side['title'])
            . '</p><nav aria-label="' . e($side['title']) . '"><ol>' . sx_side_menu_items($side) . '</ol></nav>' . $cta . '</aside>';
    }
    if (!empty($ctx['sample_notice']) && !empty($ctx['show_sample_notice'])) { // banner is opt-in ("sample_notice": true); the demo gate still applies
        // Sample (made-up) reviews or articles: a banner on every page, not removable by config (briefs 07, 09).
        SX::$used['_sample'] = 1;
        $slots['top'] = '<p class="' . cls('sample') . '" role="note">' . sx_icon('info') . e(t($ctx['sample_notice'])) . '</p>' . $slots['top'];
    }
    if (!empty($page['h1']) && ($ctx['h1_from'] ?? 'top') === 'top') { // the H1 set for this page (the job's CSV): the top block's heading says it
        foreach (['top', 'header', 'main'] as $k) {
            $n = 0;
            $slots[$k] = preg_replace_callback('#(<h1\b[^>]*>)(.*?)(</h1>)#s', fn($m) => $m[1] . e($page['h1']) . $m[3], $slots[$k], 1, $n);
            if ($n) {
                break;
            }
        }
    }
    if (($ctx['h1_from'] ?? 'top') === 'text') { // the page's H1 comes from the main text: every other H1 (the top block's) becomes a paragraph that looks the same
        $own = cls('mtext', 'title');
        $hasText = false;
        foreach ($slots as $h) {
            $hasText = $hasText || preg_match('#<h1 class="' . preg_quote($own, '#') . '"#', $h);
        }
        if ($hasText) { // a page without the main text's H1 keeps the top block's
            foreach ($slots as $k => $h) {
                $slots[$k] = preg_replace_callback('#<h1\b([^>]*)>(.*?)</h1>#s', function ($m) use ($own) {
                    if (str_contains($m[1], 'class="' . $own . '"')) {
                        return $m[0];
                    }
                    $attrs = preg_match('#\bclass="#', $m[1]) ? preg_replace('#\bclass="#', 'class="' . cls('h1') . ' ', $m[1], 1) : $m[1] . ' class="' . cls('h1') . '"';
                    return '<p' . $attrs . '>' . $m[2] . '</p>';
                }, $h);
            }
        }
    }
    $slots = sx_lang_place($slots); // multi-language sites: the switcher (the header places its own)
    $css = sx_minify_css(':root { color-scheme: ' . ($preset['theme'] === 'dark' ? 'dark' : 'light') . "; }\n"
        . sx_vars_to_css(sx_token_vars($preset), ':root')) . sx_collect_css();
    $lang = sx_html_lang($ctx['locale'], $ctx['market']['id'], $ctx['market']);
    $title = e($page['title'] ?? $ctx['site']['name']);
    $desc = e($page['description'] ?? '');
    $fonts = e(sx_google_fonts_url([$preset]));
    $sprite = sx_sprite();
    SX::$weights = ['blocks' => $blockBytes, 'css' => strlen($css), 'sprite' => strlen($sprite)];
    if (!empty($ctx['xray'])) {
        // Builder only: CSS bytes per block (minified, before prefixing) so the X-ray can show what each block costs.
        $root = $ctx['root'];
        SX::$weights['css_base'] = strlen(sx_minify_css(file_get_contents("$root/tokens/base.css")));
        foreach (array_keys(SX::$used) as $n) {
            $src = is_file("$root/blocks/$n/style.css") ? file_get_contents("$root/blocks/$n/style.css") : '';
            foreach (array_keys(SX::$variantsUsed[$n] ?? []) as $v) {
                $src .= is_file("$root/blocks/$n/variants/$v.css") ? file_get_contents("$root/blocks/$n/variants/$v.css") : '';
            }
            SX::$weights['css_blocks'][$n] = strlen(sx_minify_css($src));
        }
    }
    $pid = SX::$ctx['page_id'] ?? null;
    $canonical = $pid ? sx_abs_url($pid) : ($ctx['site']['url'] ?? null);
    $canonicalTag = ($canonical ? '<link rel="canonical" href="' . e($canonical) . '">' : '') . sx_lang_head();
    $bodyAttr = $pid ? ' data-page="' . e($pid) . '"' : ''; // analytics: which page a data-cta click came from
    $bodyAttr .= ($ctx['rows'] ?? 'swipe') === 'stack' ? ' data-rows="stack"' : ''; // rows of cards stack instead of scrolling sideways
    $bodyAttr .= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : ''; // sidebar layout
    $skip = '<a class="' . cls('skip') . '" href="#main">' . e(t('skip_link')) . '</a>';
    $webPage = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $page['title'] ?? $ctx['site']['name'], 'inLanguage' => $lang] + ($canonical ? ['url' => $canonical] : []);
    $base = !empty($ctx['site']['url']) ? rtrim($ctx['site']['url'], '/') : null;
    $icon = sx_site_icon();
    $home = $pid ? sx_abs_url('home') : $base;
    $org = array_filter(['@type' => 'Organization', 'name' => $ctx['site']['name'], 'url' => $home, 'logo' => $base ? "$base/{$icon['file']}" : null]);
    $ld = array_merge([$webPage], SX::$jsonld);
    if (($pid === 'home' || !$pid) && $canonical) {
        $ld[] = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $ctx['site']['name'], 'url' => $canonical, 'inLanguage' => $lang];
        $ld[] = ['@context' => 'https://schema.org'] + $org;
    }
    if (($item = sx_page_item()) && !empty($ctx['criteria'])) { // a brand's review page: the site's editorial score as the review's rating
        $ld[] = ['@context' => 'https://schema.org', '@type' => 'Review', 'name' => $page['title'] ?? sx_casino($item)['name'], 'inLanguage' => $lang,
            'itemReviewed' => ['@type' => 'Organization', 'name' => sx_casino($item)['name']],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => round(sx_casino_score($item), 1), 'bestRating' => 10, 'worstRating' => 0],
            'author' => $org, 'publisher' => $org] + ($canonical ? ['url' => $canonical] : []);
    }
    $jsonld = implode("\n", array_map(fn($o) => '<script type="application/ld+json">' . json_encode($o, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>', $ld));
    // sharing previews (Open Graph, X/Twitter): og-image.png is the site's first screen, added when the site is downloaded
    $isArticle = (bool)array_filter(SX::$jsonld, fn($o) => in_array($o['@type'] ?? '', ['Article', 'NewsArticle'], true));
    $og = ['og:type' => $isArticle ? 'article' : 'website', 'og:site_name' => $ctx['site']['name'], 'og:title' => $page['title'] ?? $ctx['site']['name'],
        'og:description' => $page['description'] ?? '', 'og:locale' => str_replace('-', '_', $lang), 'og:url' => $canonical, 'og:image' => $base ? "$base/og-image.png" : null];
    $social = '';
    foreach (array_filter($og, fn($v) => $v !== null && $v !== '') as $k => $v) {
        $social .= '<meta property="' . $k . '" content="' . e($v) . '">';
    }
    $social .= '<meta name="twitter:card" content="' . ($base ? 'summary_large_image' : 'summary') . '">';
    $iconTag = '<link rel="icon" href="' . e($icon['file']) . '"' . ($icon['type'] ? ' type="' . $icon['type'] . '"' : '') . '>';
    // App pages: iOS Smart App Banner when the brand has an App Store ID and the site offers iOS.
    $appId = $ctx['brand']['app']['app_store_id'] ?? null;
    if (isset(SX::$used['app-hero']) && $appId && in_array('ios', sx_app_platforms(), true)) {
        $jsonld .= "\n" . '<meta name="apple-itunes-app" content="app-id=' . e($appId) . '">';
    }

    // Drop template indentation and blank lines: every "newline + indent" becomes one newline, so a
    // whitespace character still separates inline elements and rendering is unchanged. Also applied
    // inside our inline scripts (no template literals or multi-line strings there).
    foreach ($slots as $k => $html) {
        $slots[$k] = trim(preg_replace('/\n\s+/', "\n", $html));
    }

    return <<<HTML
<!doctype html>
<html lang="$lang" dir="{$ctx['market']['dir']}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$title</title>
<meta name="description" content="$desc">
$canonicalTag
$iconTag
$social
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="$fonts">
$jsonld
<style>
$css
</style>
</head>
<body$bodyAttr>
$skip
{$slots['top']}
{$slots['header']}
$aside
<main id="main">
{$slots['main']}
</main>
{$slots['footer']}
{$slots['overlay']}
$sprite
</body>
</html>

HTML;
}

/**
 * The site's icon (favicon, and the Organization logo in the schema): a square uploaded logo as it is; else favicon.svg,
 * the brand mark in the brand colour, or, for a wide uploaded logo (a wordmark), the name's first letter on the brand colour.
 * Returns ['file' => path from the site root, 'type' => MIME type or null, 'svg' => favicon.svg's content or null].
 */
function sx_site_icon(): array
{
    $b = SX::$ctx['brand'];
    if (!empty($b['logo_image']) && !sx_logo_wide($b)) {
        return ['file' => $b['logo_image'], 'type' => null, 'svg' => null];
    }
    $color = $b['brand_color'] ?? '#333333';
    if (empty($b['logo_image']) && !empty($b['logo'])) {
        $svg = trim(file_get_contents(sx_brand_file(SX::$ctx['root'], $b['logo'])));
        $svg = preg_replace('/\s+aria-hidden="true"/', '', $svg);
        if (!str_contains($svg, 'xmlns=')) {
            $svg = preg_replace('/<svg\b/', '<svg xmlns="http://www.w3.org/2000/svg"', $svg, 1);
        }
        $svg = preg_replace('/<svg\b/', '<svg style="color:' . e($color) . '"', $svg, 1);
    } else {
        $hex = ltrim($color, '#');
        $hex = strlen($hex) === 3 ? preg_replace('/(.)/', '$1$1', $hex) : str_pad(substr($hex, 0, 6), 6, '0');
        [$r, $g, $bl] = array_map(fn($x) => hexdec($x) / 255, str_split($hex, 2));
        $ink = 0.2126 * $r + 0.7152 * $g + 0.0722 * $bl > 0.55 ? '#111111' : '#FFFFFF';
        $letter = e(mb_strtoupper(mb_substr(trim($b['name'] ?? SX::$ctx['site']['name'] ?? '?'), 0, 1)));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="' . e($color) . '"/>'
            . '<text x="32" y="44" font-family="Arial,Helvetica,sans-serif" font-size="36" font-weight="700" text-anchor="middle" fill="' . $ink . '">' . $letter . '</text></svg>';
    }
    return ['file' => 'favicon.svg', 'type' => 'image/svg+xml', 'svg' => $svg . "\n"];
}
