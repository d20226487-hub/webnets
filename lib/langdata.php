<?php
/**
 * Languages: the built-in ones (i18n/strings.json) and the ones added in the generator (i18n/added/<code>.json, page
 * «Languages»). An added file: {code, name, native, note, glossary, texts: {<id>: {t, s, by, flag}}}, ids being
 * "string:<strings.json key>", "phrase:<key>" (sentences written from brand facts), "tagline:<publisher>",
 * "signature:<provider>", "slug:<page>", "sport:<id>", "league:<id>" and "bet:<id>". A built-in language may have a file too: its missing or edited texts.
 *
 * A variation is a language as one country writes it: code <language>-<country> in lower case (es-mx, tag es-MX). A text
 * it does not have is its parent language's.
 */

/** A language code of the project: "es", or a variation "es-mx". */
const SX_LANG_RE = '[a-z]{2,3}(?:-[a-z]{2})?';
/** ISO 639-1 languages and ISO 3166-1 countries: the codes search engines read in lang and hreflang. */
const SX_ISO_LANGS = 'aa ab ae af ak am an ar as av ay az ba be bg bi bm bn bo br bs ca ce ch co cr cs cu cv cy da de dv dz ee el en eo es et eu fa ff fi fj fo fr fy ga gd gl gn gu gv ha he hi ho hr ht hu hy hz ia id ie ig ii ik io is it iu ja jv ka kg ki kj kk kl km kn ko kr ks ku kv kw ky la lb lg li ln lo lt lu lv mg mh mi mk ml mn mr ms mt my na nb nd ne ng nl nn no nr nv ny oc oj om or os pa pi pl ps pt qu rm rn ro ru rw sa sc sd se sg si sk sl sm sn so sq sr ss st su sv sw ta te tg th ti tk tl tn to tr ts tt tw ty ug uk ur uz ve vi vo wa wo xh yi yo za zh zu';
const SX_ISO_COUNTRIES = 'AD AE AF AG AI AL AM AO AQ AR AS AT AU AW AX AZ BA BB BD BE BF BG BH BI BJ BL BM BN BO BQ BR BS BT BV BW BY BZ CA CC CD CF CG CH CI CK CL CM CN CO CR CU CV CW CX CY CZ DE DJ DK DM DO DZ EC EE EG EH ER ES ET FI FJ FK FM FO FR GA GB GD GE GF GG GH GI GL GM GN GP GQ GR GS GT GU GW GY HK HM HN HR HT HU ID IE IL IM IN IO IQ IR IS IT JE JM JO JP KE KG KH KI KM KN KP KR KW KY KZ LA LB LC LI LK LR LS LT LU LV LY MA MC MD ME MF MG MH MK ML MM MN MO MP MQ MR MS MT MU MV MW MX MY MZ NA NC NE NF NG NI NL NO NP NR NU NZ OM PA PE PF PG PH PK PL PM PN PR PS PT PW PY QA RE RO RS RU RW SA SB SC SD SE SG SH SI SJ SK SL SM SN SO SR SS ST SV SX SY SZ TC TD TF TG TH TJ TK TL TM TN TO TR TT TV TW TZ UA UG UM US UY UZ VA VC VE VG VI VN VU WF WS YE YT ZA ZM ZW';
/** Codes people write by mistake (a country's code for its language, three letters) => the right one. */
const SX_LANG_MEANT = ['ua' => 'uk', 'cz' => 'cs', 'gr' => 'el', 'jp' => 'ja', 'cn' => 'zh', 'kz' => 'kk', 'dk' => 'da', 'by' => 'be', 'rs' => 'sr', 'al' => 'sq', 'am' => 'hy', 'us' => 'en', 'gb' => 'en', 'mx' => 'es', 'at' => 'de', 'in' => 'hi', 'iw' => 'he',
    'eng' => 'en', 'spa' => 'es', 'mex' => 'es-MX', 'arg' => 'es-AR', 'esp' => 'es', 'por' => 'pt', 'fra' => 'fr', 'fre' => 'fr', 'deu' => 'de', 'ger' => 'de', 'ita' => 'it', 'rus' => 'ru', 'ukr' => 'uk', 'kaz' => 'kk', 'pol' => 'pl', 'tur' => 'tr', 'nld' => 'nl', 'dut' => 'nl'];

/** The parent language of a variation ("es-mx": "es"); any other code itself. */
function sx_lang_base(string $code): string
{
    return explode('-', $code, 2)[0];
}

/** What a {lang: value} map has for a language: its own, else its parent language's, else null. */
function sx_lang_of(array $map, string $code)
{
    return $map[$code] ?? $map[sx_lang_base($code)] ?? null;
}

/**
 * What is wrong with a page's language tag for browsers and search engines, or null: {msg, args} (the generator shows
 * it in its own language).
 */
function sx_lang_tag_problem(string $tag): ?array
{
    $langs = explode(' ', SX_ISO_LANGS);
    $countries = explode(' ', SX_ISO_COUNTRIES);
    if (!preg_match('/^([A-Za-z]{2,3})(?:-([A-Za-z]{4}))?(?:-([A-Za-z0-9]{2,8}))?$/', $tag, $m)) {
        return ['msg' => '«{0}» is not a language tag. Write the language and the country, for example es-MX.', 'args' => [$tag]];
    }
    $l = strtolower($m[1]);
    $r = strtoupper($m[3] ?? '');
    if (!in_array($l, $langs, true)) {
        $meant = SX_LANG_MEANT[$l] ?? null;
        return $meant ? ['msg' => '«{0}»: «{1}» is not a recognized language code. Did you mean «{2}»?', 'args' => [$tag, $l, $meant]]
            : (strlen($l) === 3 ? ['msg' => '«{0}»: search engines read two-letter language codes only, and «{1}» has three letters.', 'args' => [$tag, $l]]
            : ['msg' => '«{0}»: «{1}» is not a recognized language code.', 'args' => [$tag, $l]]);
    }
    if ($r !== '' && !in_array($r, $countries, true)) {
        return ctype_digit($r) ? ['msg' => '«{0}»: search engines read a country as two letters, and «{1}» is a region number.', 'args' => [$tag, $r]]
            : ($r === 'UK' ? ['msg' => '«{0}»: «{1}» is not a recognized country code. Did you mean «{2}»?', 'args' => [$tag, $r, 'GB']]
            : ['msg' => '«{0}»: «{1}» is not a recognized country code.', 'args' => [$tag, $r]]);
    }
    return null;
}

/** The languages of a market whose page tag is not recognized: [{lang, market, tag, msg, args}]. A demo market is no real country. */
function sx_lang_tag_warnings(array $market, ?array $only = null): array
{
    $out = [];
    foreach (!empty($market['demo_only']) ? [] : ($market['locales'] ?? []) as $l) {
        if ($only === null || in_array($l, $only, true)) {
            $tag = sx_html_lang($l, $market['id'], $market);
            $p = sx_lang_tag_problem($tag);
            if ($p) {
                $out[] = ['lang' => $l, 'market' => $market['id'], 'tag' => $tag] + $p;
            }
        }
    }
    return $out;
}

const SX_LANG_BASE = [
    'en' => ['name' => 'English', 'native' => 'English'], 'ru' => ['name' => 'Russian', 'native' => 'Русский'], 'kk' => ['name' => 'Kazakh', 'native' => 'Қазақша'],
    'pt' => ['name' => 'Portuguese', 'native' => 'Português'],
];

/** The files of i18n/added: [code => data]. $fresh reads them again (after one was written). */
function sx_lang_files(bool $fresh = false): array
{
    static $cache = null;
    if ($cache === null || $fresh) {
        $cache = [];
        foreach (glob(dirname(__DIR__) . '/i18n/added/*.json') ?: [] as $f) {
            $d = json_decode((string)@file_get_contents($f), true);
            $c = basename($f, '.json');
            if (is_array($d) && preg_match('/^' . SX_LANG_RE . '$/', $c)) {
                $cache[$c] = $d;
            }
        }
    }
    return $cache;
}

/** Every language: [code => [name (English), native, added]]. */
function sx_languages(): array
{
    $out = array_map(fn($l) => $l + ['added' => false], SX_LANG_BASE);
    foreach (sx_lang_files() as $c => $d) {
        $out[$c] ??= ['name' => $d['name'] ?? $c, 'native' => $d['native'] ?? ($d['name'] ?? $c), 'added' => true];
    }
    return $out;
}

function sx_lang_name(string $code): string
{
    return sx_languages()[$code]['name'] ?? $code;
}

/** The language's name for the AI, with the style note given on the Languages page («address the reader as vos»). */
function sx_lang_for_ai(string $code): string
{
    $note = trim((string)(sx_lang_files()[$code]['note'] ?? ''));
    return sx_lang_name($code) . ($note !== '' ? " ($note)" : '');
}

function sx_lang_native(string $code): string
{
    return sx_languages()[$code]['native'] ?? $code;
}

/** A text of an added language ("phrase:games", "tagline:emfoco"…), or null. */
function sx_lang_text(string $id, string $code): ?string
{
    foreach (array_unique([$code, sx_lang_base($code)]) as $c) { // a variation: its own, else its parent language's
        $t = sx_lang_files()[$c]['texts'][$id]['t'] ?? null;
        if (is_string($t) && $t !== '') {
            return $t;
        }
    }
    return null;
}

/** The UI strings with the added languages in them: [key => [lang => text]]. */
function sx_strings(string $root): array
{
    static $base = [];
    $base[$root] ??= json_decode(file_get_contents("$root/i18n/strings.json"), true);
    $out = $base[$root];
    $files = sx_lang_files();
    uksort($files, fn($a, $b) => strlen($a) <=> strlen($b) ?: strcmp($a, $b)); // the parent languages first
    foreach ($files as $c => $d) {
        if (sx_lang_base($c) !== $c) {
            foreach ($out as $k => $map) {
                if (is_array($map) && isset($map[sx_lang_base($c)])) {
                    $out[$k][$c] = $map[sx_lang_base($c)];
                }
            }
        }
        foreach ($d['texts'] ?? [] as $id => $x) {
            $k = str_starts_with($id, 'string:') ? substr($id, 7) : null;
            if ($k !== null && isset($out[$k]) && is_array($out[$k]) && is_string($x['t'] ?? null) && $x['t'] !== '') {
                $out[$k][$c] = $x['t'];
            }
        }
    }
    return $out;
}

/** A {lang: text} map with the added languages' texts ($id: "tagline:emfoco") in it. */
function sx_lang_fill($map, string $id)
{
    if (is_array($map)) {
        foreach (array_keys(sx_lang_files()) as $c) {
            $t = sx_lang_text($id, $c);
            if ($t !== null) {
                $map[$c] = $t;
            }
        }
    }
    return $map;
}

/** Which form a count takes: ".one", ".few" or "" (many): 1 item, 2–4 items where the language tells them apart. */
function sx_plural_form(string $lang, int $n): string
{
    $lang = sx_lang_base($lang);
    $d = $n % 10;
    $h = $n % 100;
    if (in_array($lang, ['ru', 'uk', 'be', 'sr', 'hr', 'bs'], true)) {
        return $d === 1 && $h !== 11 ? '.one' : ($d >= 2 && $d <= 4 && ($h < 12 || $h > 14) ? '.few' : '');
    }
    if ($lang === 'pl') {
        return $n === 1 ? '.one' : ($d >= 2 && $d <= 4 && ($h < 12 || $h > 14) ? '.few' : '');
    }
    if (in_array($lang, ['cs', 'sk'], true)) {
        return $n === 1 ? '.one' : ($n >= 2 && $n <= 4 ? '.few' : '');
    }
    if ($lang === 'lt') {
        return $d === 1 && $h !== 11 ? '.one' : ($d >= 2 && ($h < 11 || $h > 19) ? '.few' : '');
    }
    if ($lang === 'lv') {
        return $d === 1 && $h !== 11 ? '.one' : '';
    }
    if ($lang === 'ro') {
        return $n === 1 ? '.one' : ($n === 0 || ($h > 0 && $h < 20) ? '.few' : '');
    }
    if ($lang === 'sl') {
        return $h === 1 ? '.one' : ($h >= 2 && $h <= 4 ? '.few' : '');
    }
    return $n === 1 ? '.one' : '';
}
