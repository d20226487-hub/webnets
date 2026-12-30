<?php
/** Site-level helpers shared by the static builder and the style-tile generator. */

require_once __DIR__ . '/tokens.php';
require_once __DIR__ . '/render.php';

function sx_json(string $file): array
{
    // a file another process is replacing can read as missing or empty for a moment (a Docker folder shared with the
    // host does that during a rename): try again shortly before giving up
    for ($try = 1; ; $try++) {
        $raw = @file_get_contents($file);
        if ($raw !== false && $raw !== '') {
            try {
                return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                if ($try >= 4) {
                    throw $e;
                }
            }
        } elseif ($try >= 4) {
            return json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        }
        usleep(50000 * $try);
    }
}

/**
 * A legal or policy block. Throws, unless the site config sets "override_blocks": true:
 * then it is recorded as a warning and the build goes on.
 */
function sx_legal_block(string $msg): void
{
    if (empty(SX::$ctx['override_blocks'])) {
        throw new RuntimeException($msg);
    }
    $w = "Override: $msg";
    if (!in_array($w, SX::$warnings, true)) {
        SX::$warnings[] = $w;
    }
}

/**
 * A block a normal build handles quietly (a section skipped, a variant swapped). Returns true when the caller should
 * render as asked anyway ("override_blocks", recorded as a warning); throws for a generator probe ("probe_blocks");
 * otherwise false: the caller keeps its usual fallback.
 */
function sx_soft_block(string $msg): bool
{
    if (!empty(SX::$ctx['override_blocks'])) {
        sx_legal_block($msg);
        return true;
    }
    if (!empty(SX::$ctx['probe_blocks'])) {
        throw new RuntimeException($msg);
    }
    return false;
}

/**
 * Brand data overlay: user brands (e.g. from the website network generator) live outside the repo,
 * in data/overlay/brands/ (or SX_BRAND_OVERLAY), with the same layout as brands/.
 */
function sx_brand_overlay(string $root): string
{
    return getenv('SX_BRAND_OVERLAY') ?: "$root/data/overlay/brands";
}

/** Path of a brand data file (logo, feed, catalog): the overlay copy when there is one. */
function sx_brand_file(string $root, string $rel): string
{
    $o = sx_brand_overlay($root) . "/$rel";
    return is_file($o) ? $o : "$root/brands/$rel";
}

/** A shared brand data file (operators, facts, ratings) with the overlay's entries merged in. */
function sx_brand_data(string $root, string $rel): array
{
    $data = is_file("$root/brands/$rel") ? sx_json("$root/brands/$rel") : [];
    $o = sx_brand_overlay($root) . "/$rel";
    if (is_file($o)) {
        foreach (sx_json($o) as $k => $v) {
            $data[$k] = $k === 'brands' && is_array($data[$k] ?? null) ? array_replace($data[$k], $v) : $v;
        }
    }
    if ($rel === 'publishers.json') { // their taglines in the languages added in the generator
        foreach ($data as $id => $p) {
            if (isset($p['tagline']) && is_array($p['tagline'])) {
                $data[$id]['tagline'] = sx_lang_fill($p['tagline'], "tagline:$id");
            }
        }
    }
    return $data;
}

function sx_market(string $id, string $root): array
{
    return sx_json("$root/markets/$id.json");
}

function sx_brand(string $id, string $root): array
{
    $all = sx_brand_data($root, 'operators.json');
    if (!isset($all[$id])) {
        throw new RuntimeException("Unknown brand '$id'");
    }
    return $all[$id] + ['id' => $id];
}

/** Seeded class prefix such as "kv-" or "tru-". Always starts with a letter. */
function sx_auto_prefix(string $seed): string
{
    $c = 'bcdfghjklmnprstvz';
    $v = 'aeiou';
    $h = crc32("prefix|$seed");
    $len = 2 + $h % 2;
    $out = '';
    for ($i = 0; $i < $len; $i++) {
        $set = $i % 2 ? $v : $c;
        $out .= $set[($h >> ($i * 5)) % strlen($set)];
    }
    return "$out-";
}

/** HTML lang attribute for a locale within a market: the market's "html_lang" map, else a plain default. */
function sx_html_lang(string $locale, string $market, ?array $data = null): string
{
    if (isset($data['html_lang'][$locale])) {
        return $data['html_lang'][$locale];
    }
    if (sx_lang_base($locale) !== $locale) { // a variation names its country itself: es-mx is es-MX in every market
        return sx_lang_base($locale) . '-' . strtoupper(substr($locale, strlen(sx_lang_base($locale)) + 1));
    }
    $market = $market === 'uk' ? 'gb' : $market;
    return ['en' => strlen($market) === 2 ? 'en-' . strtoupper($market) : 'en', 'pt' => $market === 'pt' ? 'pt-PT' : 'pt-BR', 'ru' => $market === 'kz' ? 'ru-KZ' : 'ru', 'kk' => 'kk-KZ'][$locale] ?? (strlen($market) === 2 && $market !== 'xx' ? "$locale-" . strtoupper($market) : $locale);
}

/**
 * Build the render context from a site config.
 * Returns [ctx, preset (with overrides), warnings].
 */
function sx_site_context(array $cfg, string $root): array
{
    $warn = [];
    $market = sx_market($cfg['market'], $root);
    if (!empty($cfg['publisher'])) {
        // Multi-brand sites are branded as the publisher (brands/publishers.json), not as one operator.
        $pubs = sx_brand_data($root, 'publishers.json');
        $brand = ($pubs[$cfg['publisher']] ?? throw new RuntimeException("Unknown publisher '{$cfg['publisher']}' (brands/publishers.json)."))
            + ['id' => $cfg['publisher'], 'publisher' => true];
    } else {
        $brand = sx_brand($cfg['brand'], $root);
    }
    if (!empty($market['demo_only']) && empty($cfg['demo'])) {
        throw new RuntimeException("Market '{$market['id']}' is a demo-only market and cannot be used for real sites. (Demos set \"demo\": true.)");
    }
    $locale = $cfg['locale'] ?? $market['default_locale'];
    if (!empty($cfg['rules_market']) && $cfg['rules_market'] !== $market['id']) {
        // a language version for another market: that market's rules (compliance copy, age, allowed offers and
        // verticals, language tags) with the site's own market data (currency, payments, brand data)
        $rules = sx_market($cfg['rules_market'], $root);
        foreach (['compliance', 'min_age', 'promotions', 'verticals', 'html_lang', 'dir', 'required_pages', 'locale_formats', 'date_format'] as $k) {
            if (array_key_exists($k, $rules)) {
                $market[$k] = $rules[$k];
            }
        }
        $market['locales'] = array_values(array_unique(array_merge($market['locales'], $rules['locales'])));
        $market['rules_id'] = $rules['id'];
        $market['rules_name'] = $rules['name'] ?? $rules['id'];
    }

    if (!in_array($market['id'], $brand['markets'], true)) {
        $warn[] = "Brand '{$brand['id']}' is not listed as licensed in market '{$market['id']}'.";
    }
    if (!in_array($locale, $market['locales'], true)) {
        $warn[] = "Locale '$locale' is not a locale of market '{$market['id']}'.";
    }
    if (is_string($cfg['brand_tagline'] ?? null)) { // this site's own line under the brand's name (generated sites)
        $brand['tagline'] = [$locale => $cfg['brand_tagline']];
    }
    $allowed = array_filter($brand['verticals'], function ($v) use ($market) {
        $gate = ['live' => 'sports', 'live-casino' => 'casino'][$v] ?? $v;
        return !empty($market['verticals'][$gate]);
    });
    if (!$allowed) {
        $warn[] = "None of brand '{$brand['id']}' verticals are permitted in market '{$market['id']}'.";
    }

    $suffix = $market['compliance']['brand_domain_suffix'] ?? null;
    $go = $cfg['links']['go'] ?? null;
    if ($suffix && $go && $go !== '#keitaro' && empty($brand['publisher']) && !str_ends_with((string)parse_url($go, PHP_URL_HOST), $suffix)) { // the tracker's links are set up on the host
        $warn[] = "Brand link '$go' must point to a {$suffix} domain in market '{$market['id']}'.";
    }

    // Game providers (vendor pages): all known studios, plus the one this site is about.
    $providers = [];
    foreach (array_diff_key(sx_json("$root/brands/providers.json"), ['_note' => 1]) as $pid => $p) {
        if (isset($p['signature'])) {
            $p['signature'] = sx_lang_fill($p['signature'], "signature:$pid");
        }
        $providers[$pid] = $p + ['id' => $pid];
    }
    $provider = null;
    if (!empty($cfg['provider'])) {
        $provider = $providers[$cfg['provider']] ?? throw new RuntimeException("Unknown provider '{$cfg['provider']}' (brands/providers.json).");
    }

    $seed = $cfg['seed'] ?? ($cfg['id'] ?? 'site');
    $prefix = ($cfg['prefix'] ?? 'sx-') === 'auto' ? sx_auto_prefix($seed) : ($cfg['prefix'] ?? 'sx-');
    // fixed brand colours (job form or a site's edits): the whole palette follows them, with no colour rotation or
    // light / dark swap of the preset, and the brand's mark takes the primary colour
    $brandColors = array_filter(is_array($cfg['brand_colors'] ?? null) ? $cfg['brand_colors'] : [], fn($v) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v));
    if (!empty($brandColors['primary'])) {
        $brand['brand_color'] = $brandColors['primary'];
    }
    $variant = $brandColors ? sx_load_preset($cfg['preset'], $root) : sx_style_variant(sx_load_preset($cfg['preset'], $root), (int)($cfg['style']['hue'] ?? 0), !empty($cfg['style']['flip']));
    $preset = sx_merge_tokens(sx_merge_tokens($variant, sx_look_tokens($cfg['look'] ?? null, $brand, $root, $provider, (int)($cfg['look_variant'] ?? 0))), $cfg['tokens'] ?? []);
    if ($brandColors) {
        $preset = sx_brand_theme($preset, $brandColors);
    }
    if (isset($cfg['platform']) && !in_array($cfg['platform'], ['ios', 'android'], true)) {
        throw new RuntimeException("platform must be 'ios' or 'android' (omit it for a site that serves both).");
    }

    $ctx = [
        'root' => $root,
        'market' => $market,
        'locale' => $locale,
        'brand' => $brand,
        'seed' => $seed,
        'prefix' => $prefix,
        'site' => ($cfg['site'] ?? []) + ['name' => $brand['name']],
        'links' => ($cfg['links'] ?? []) + ['go' => '#go'],
        'cta_label' => $cfg['cta_label'] ?? null,
        'cta_short' => $cfg['cta_short'] ?? null,
        'site_strings' => $cfg['site_strings'] ?? null,
        'promo_text' => $cfg['promo_text'] ?? null, // the site's own wording of offers ({locale, map: {promo id: {title, eligible}}}; lib/promo.php) // the site's own wording of UI strings ({locale, map}; lib/render.php sx_context)
        'today' => $cfg['today'] ?? date('Y-m-d'), // pin in demos so offer-expiry checks are reproducible
        'providers' => $providers,
        'provider' => $provider,
        'devspec' => !empty($cfg['_devspec']),  // review links: block markers + data for the developer skeleton view
        'xray' => !empty($cfg['_xray']),        // builder preview: extra measurements for the X-ray panel
        'brands_list' => $cfg['brands'] ?? [],   // multi-brand sites: compared operators
        'brand_text' => is_array($cfg['brand_text'] ?? null) ? $cfg['brand_text'] : [], // this site's wording of their rating texts
        'featured' => $cfg['featured'] ?? null,  // multi-brand sites: one labelled paid slot
        'promote' => !empty($cfg['promote']) && !empty($cfg['featured']), // the site promotes its featured brand: slot always shown, general CTAs go to it
        'look' => $cfg['look'] ?? null,
        'nav_style' => $cfg['nav_style'] ?? 'top', // multi-page: top menu, sidebar guide, or hub (no menu; the home page is the map)
        'nav_side' => ($cfg['nav_side'] ?? 'left') === 'right' ? 'right' : 'left', // sidebar guide: on the left or the right of the content
        // phone menu (☰): its side, how it opens (dropdown | drawer | sheet | full), and "skip" (one-page sidebar sites:
        // no menu, the sidebar shows as a panel under the content instead)
        'menu' => [
            'side' => ($cfg['menu']['side'] ?? 'left') === 'right' ? 'right' : 'left',
            'style' => in_array($cfg['menu']['style'] ?? '', ['dropdown', 'drawer', 'sheet', 'full'], true) ? $cfg['menu']['style'] : 'dropdown',
            'skip' => !empty($cfg['menu']['skip']),
        ],
        'langs' => is_array($cfg['langs'] ?? null) ? array_values($cfg['langs']) : [], // multi-language sites: every version, the main one first (lib/langs.php)
        'lang_ui' => is_array($cfg['lang_ui'] ?? null) ? $cfg['lang_ui'] : [],
        'reviews_pick' => is_array($cfg['reviews_pick'] ?? null) ? $cfg['reviews_pick'] : null,
        'rank_scores' => is_array($cfg['rank_scores'] ?? null) ? $cfg['rank_scores'] : [], // generated rankings: each brand's criterion scores on this site // generated sites: how many user reviews and their shares by stars // where the language switcher goes and how it looks
        'licence' => is_array($cfg['licence'] ?? null) ? $cfg['licence'] : [], // the site's own licence wording (regulator, badge), over the market's
        'pins_over_angle' => !empty($cfg['pins_over_angle']), // a pinned layout outside the angle's list is kept (generated sites)
        'avoid_variants' => is_array($cfg['avoid_variants'] ?? null) ? $cfg['avoid_variants'] : [], // "block:variant" the generator's layout check found broken here
        'rows' => ($cfg['rows'] ?? 'swipe') === 'stack' ? 'stack' : 'swipe',
        'h1_from' => ($cfg['h1_from'] ?? 'top') === 'text' ? 'text' : 'top', // the page's H1: the top block's, or the main text's first h1
        // affiliate disclosure of review, ranking and news sites: a strip at the top of every page, or in the footer
        'disclosure' => in_array($cfg['disclosure'] ?? 'top', ['top', 'footer', 'off'], true) ? ($cfg['disclosure'] ?? 'top') : 'top', // off: the site owner's call, with a warning // rows of cards: a swipe row, or stacked (wrapped) everywhere
        'sidebar_look' => in_array($cfg['sidebar_look'] ?? '', ['panel', 'rail', 'cards'], true) ? $cfg['sidebar_look'] : 'panel', // desktop sidebar
        'offer_mode' => in_array($cfg['offer_mode'] ?? 'mixed', ['mixed', 'banners', 'codes'], true) ? ($cfg['offer_mode'] ?? 'mixed') : throw new RuntimeException('offer_mode must be mixed, banners or codes.'),
        'vendor_ids' => $cfg['providers'] ?? (isset($cfg['provider']) ? [$cfg['provider']] : []), // vendor pages: one studio, or several
        'file_prefix' => $cfg['file_prefix'] ?? '', // review exports: a second set of pages (e.g. img-) beside the first
        'images' => !empty($cfg['images']), // news / review sites: thumbnails on cards, hero pictures on articles and pages
        'editor' => $cfg['editor'] ?? null, // review sites: the person who maintains and moderates the pages
        'demo' => !empty($cfg['demo']),
        'override_blocks' => !empty($cfg['override_blocks']), // legal and policy blocks become warnings; the build goes on
        'probe_blocks' => !empty($cfg['probe_blocks']), // generator probe: blocks that normally only drop or swap content throw, so the job form can warn
        'show_sample_notice' => !empty($cfg['sample_notice']), // visible "sample content" banner; off for the demo gallery
        'platform_only' => $cfg['platform'] ?? null, // app sites: one platform per site (ios | android)
    ];
    return [$ctx, $preset, $warn];
}
