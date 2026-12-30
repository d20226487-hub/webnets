<?php
/**
 * Languages: adding a language and translating every built-in text into it with Vertex AI (Settings → Languages).
 * What is translated: the blocks' texts (i18n/strings.json, one-word labels included), the sentences written from brand
 * facts, the publishers' and studios' lines, the names in the sports library, the ranking sites' page addresses; and, for each market the language is
 * added to, that market's compliance texts. The results: i18n/added/<code>.json (lib/langdata.php) and markets/<id>.json.
 *
 * A run (generator/langjob.php, one at a time): 1. key terms, so every batch uses the same words; 2. the texts in batches,
 * each answer checked by code (nothing missing, {placeholders}, tags, figures, length, left in English); 3. the texts that
 * failed, asked again with the reason; 4. a second reading of all of it. What still fails is marked «to check».
 */

require_once __DIR__ . '/content.php';
require_once __DIR__ . '/brandfacts.php';
require_once __DIR__ . '/vertex.php';

const GEN_LANG_BATCH = 40;
const GEN_LANG_TERMS = ['bet (noun)', 'sports betting', 'odds', 'live betting', 'casino', 'online casino', 'slots', 'live casino', 'table games', 'sign up', 'log in', 'account', 'deposit', 'withdrawal', 'payout',
    'bonus', 'welcome bonus', 'free bets', 'free spins', 'wagering requirement', 'promo code', 'terms and conditions', 'download the app', 'review', 'rating', 'licence', 'player', 'play responsibly', 'game provider', 'verification'];
/** Languages offered first in the form: code => [English name, own name]. Any other left-to-right language can be typed in. */
const GEN_LANG_OFFER = ['es' => ['Spanish', 'Español'], 'fr' => ['French', 'Français'], 'de' => ['German', 'Deutsch'], 'it' => ['Italian', 'Italiano'], 'pl' => ['Polish', 'Polski'], 'uk' => ['Ukrainian', 'Українська'], 'tr' => ['Turkish', 'Türkçe'],
    'ro' => ['Romanian', 'Română'], 'nl' => ['Dutch', 'Nederlands'], 'cs' => ['Czech', 'Čeština'], 'sk' => ['Slovak', 'Slovenčina'], 'hu' => ['Hungarian', 'Magyar'], 'bg' => ['Bulgarian', 'Български'], 'el' => ['Greek', 'Ελληνικά'],
    'sv' => ['Swedish', 'Svenska'], 'no' => ['Norwegian', 'Norsk'], 'da' => ['Danish', 'Dansk'], 'fi' => ['Finnish', 'Suomi'], 'et' => ['Estonian', 'Eesti'], 'lv' => ['Latvian', 'Latviešu'], 'lt' => ['Lithuanian', 'Lietuvių'],
    'hr' => ['Croatian', 'Hrvatski'], 'sr' => ['Serbian', 'Српски'], 'sl' => ['Slovenian', 'Slovenščina'], 'uz' => ['Uzbek', 'Oʻzbekcha'], 'az' => ['Azerbaijani', 'Azərbaycanca'], 'ky' => ['Kyrgyz', 'Кыргызча'],
    'hy' => ['Armenian', 'Հայերեն'], 'ka' => ['Georgian', 'ქართული'], 'hi' => ['Hindi', 'हिन्दी'], 'bn' => ['Bengali', 'বাংলা'], 'id' => ['Indonesian', 'Bahasa Indonesia'], 'vi' => ['Vietnamese', 'Tiếng Việt'], 'th' => ['Thai', 'ไทย'],
    'ja' => ['Japanese', '日本語'], 'ko' => ['Korean', '한국어']];
/**
 * Variations offered per language: country => [country in English, in the language itself, style note]. Any other country
 * can be typed in. The note is a start: the form shows it and the user can change it.
 */
const GEN_LANG_VARIANTS = [
    'es' => [
        'mx' => ['Mexico', 'México', 'Mexican Spanish. Address the reader as «tú» (apuesta, crea, juega), never «vos» or «vosotros». Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular. No words used only in Argentina or Spain.'],
        'ar' => ['Argentina', 'Argentina', 'Argentine Spanish. Address the reader as «vos» (apostá, creá, jugá). Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular.'],
        'es' => ['Spain', 'España', 'Spanish of Spain. Address the reader as «tú» (apuesta, crea, juega). Slots = tragaperras, withdrawal = retirada, bonus = bono, mobile phone = móvil. No Latin American words.'],
        'co' => ['Colombia', 'Colombia', 'Colombian Spanish. Address the reader as «tú», never «vos». Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular.'],
        'cl' => ['Chile', 'Chile', 'Chilean Spanish in a neutral written style. Address the reader as «tú», never «vos». Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular.'],
        'pe' => ['Peru', 'Perú', 'Peruvian Spanish. Address the reader as «tú», never «vos». Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular.'],
        'ec' => ['Ecuador', 'Ecuador', 'Ecuadorian Spanish. Address the reader as «tú», never «vos». Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular.'],
        'uy' => ['Uruguay', 'Uruguay', 'Uruguayan Spanish. Address the reader as «vos» (apostá, creá, jugá). Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular.'],
        'us' => ['United States', 'Estados Unidos', 'Neutral Spanish for readers in the United States. Address the reader as «tú», never «vos» or «vosotros». Slots = tragamonedas, withdrawal = retiro, bonus = bono, mobile phone = celular.'],
    ],
    'pt' => ['pt' => ['Portugal', 'Portugal', 'European Portuguese, not Brazilian: spelling, verb forms («está a carregar», not «está carregando») and words of Portugal (registo, telemóvel, ecrã, levantamento for withdrawal). Avoid «você»: use the impersonal or the third person.'],
        'ao' => ['Angola', 'Angola', 'Portuguese as written in Angola: European spelling and grammar, words players in Angola use.']],
    'fr' => ['ca' => ['Canada', 'Canada', 'Canadian French (Quebec). Address the reader as «vous». Slots = machines à sous, email = courriel. Prefer French words over English borrowings.'],
        'be' => ['Belgium', 'Belgique', 'French as written in Belgium. Address the reader as «vous». Belgian words and numbers where they differ (septante, nonante).'],
        'ch' => ['Switzerland', 'Suisse', 'French as written in Switzerland. Address the reader as «vous». Swiss words where they differ.']],
    'en' => ['gb' => ['United Kingdom', 'United Kingdom', 'British English: British spelling (licence, favourite), «football» not «soccer», «mobile» not «cell phone».'],
        'us' => ['United States', 'United States', 'American English: American spelling (license, favorite), «soccer» for association football, «sportsbook» for a betting site, «cell phone» for a mobile phone.'],
        'ca' => ['Canada', 'Canada', 'Canadian English: Canadian spelling (licence as a noun, favourite), «soccer» for association football, «sportsbook» for a betting site.'],
        'au' => ['Australia', 'Australia', 'Australian English: Australian spelling, «pokies» for slots, «punt» and «punter» only where natural.'],
        'nz' => ['New Zealand', 'New Zealand', 'New Zealand English: British spelling, «pokies» for slots.'],
        'ie' => ['Ireland', 'Ireland', 'Irish English: British spelling, «football» or «soccer» as natural in Ireland.'],
        'in' => ['India', 'India', 'Indian English: British spelling, cricket terms where sports are named, simple sentences.'],
        'za' => ['South Africa', 'South Africa', 'South African English: British spelling, «soccer» for association football.'],
        'ng' => ['Nigeria', 'Nigeria', 'Nigerian English: British spelling, «football», simple sentences.']],
    'de' => ['at' => ['Austria', 'Österreich', 'German as written in Austria: Austrian words where they differ.'], 'ch' => ['Switzerland', 'Schweiz', 'Swiss Standard German: always «ss», never «ß»; Swiss words where they differ.']],
    'nl' => ['be' => ['Belgium', 'België', 'Dutch as written in Flanders: Belgian words where they differ.']],
    'it' => ['ch' => ['Switzerland', 'Svizzera', 'Italian as written in Switzerland: Swiss words where they differ.']],
];
const GEN_LANG_RTL = ['ar', 'he', 'fa', 'ur', 'ps', 'yi'];

/* ---------------------------------------------------------------- what there is to translate */

/** Where each UI string is used, for the translator: [key => "header, footer"]. */
function gen_lang_where(): array
{
    global $GEN_ROOT;
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    foreach (array_merge(glob("$GEN_ROOT/blocks/*/*.php"), glob("$GEN_ROOT/lib/*.php")) as $f) {
        $name = str_contains($f, '/blocks/') ? basename(dirname($f)) : 'page: ' . basename($f, '.php');
        if (preg_match_all("/['\"]([a-z][a-z0-9_]*(?:\\.[a-z0-9_]+)*)['\"]/", file_get_contents($f), $m)) {
            foreach (array_unique($m[1]) as $k) {
                $map[$k][$name] = 1;
            }
        }
    }
    return $map = array_map(fn($x) => implode(', ', array_slice(array_keys($x), 0, 3)), $map);
}

/** Every built-in text: [id => [en, ru, group, where]]. */
function gen_lang_sources(): array
{
    global $GEN_ROOT;
    static $out = null;
    if ($out !== null) {
        return $out;
    }
    $out = [];
    $where = gen_lang_where();
    $add = function (string $id, $map, string $group, string $w) use (&$out) {
        $en = is_array($map) ? ($map['en'] ?? null) : $map;
        if (is_string($en) && trim($en) !== '') {
            $out[$id] = ['en' => $en, 'ru' => is_array($map) ? ($map['ru'] ?? '') : '', 'group' => $group, 'where' => $w];
        }
    };
    foreach (json_decode(file_get_contents("$GEN_ROOT/i18n/strings.json"), true) as $k => $map) {
        if (!is_array($map)) {
            continue;
        }
        [$base, $prod] = explode('@', $k) + [1 => ''];
        $w = $where[$base] ?? (explode('.', $base)[0]);
        $add("string:$k", $map, 'blocks', $w . ($prod !== '' ? " (wording for a $prod site)" : '')
            . (str_ends_with($base, '.one') ? ' (the form used with 1)' : (str_ends_with($base, '.few') ? ' (the form used with small numbers such as 2, 3, 4)' : (isset($map['en']) && str_contains($map['en'], '{n}') ? ' (with a number)' : ''))));
    }
    foreach (GEN_RATING_TPL as $k => $map) {
        $add("phrase:$k", $map, 'phrases', 'a brand rating sentence or a part of one');
    }
    foreach (GEN_TIME_TPL as $k => $en) {
        $form = str_ends_with($k, '.one') ? ' (with 1)' : (str_ends_with($k, '.few') ? ' (with small numbers such as 2, 3, 4)' : ' (with larger numbers such as 5, 10, 30)');
        $add("phrase:$k", $en, 'phrases', (str_starts_with($k, 'review.') ? 'a time in a player’s review, read after the word for «in» (withdrawn in …)' : 'a time in the sentence «Withdrawals in …»') . $form);
    }
    foreach (sx_json("$GEN_ROOT/brands/publishers.json") as $id => $p) {
        $add("tagline:$id", $p['tagline'] ?? null, 'lines', 'a review or news site’s line under its name');
    }
    foreach (sx_json("$GEN_ROOT/brands/providers.json") as $id => $p) {
        $add("signature:$id", is_array($p) ? ($p['signature'] ?? null) : null, 'lines', 'what a game studio is known for');
    }
    $lib = sx_sports_data(); // names in the sports library; leagues whose name is the same everywhere are left out
    foreach ($lib['sports'] as $s) {
        $add("sport:{$s['id']}", $s['name'], 'sports', 'the name of a sport on a betting site');
        foreach ($s['leagues'] as $l) {
            if (!empty($l['translate'])) {
                $add("league:{$l['id']}", $l['name'], 'sports', "a {$s['name']['en']} league or tournament, by the name the press in this language uses");
            }
        }
    }
    foreach ($lib['bets'] as $b => $map) {
        $add("bet:$b", $map, 'sports', 'a bet type on a betting site, the term bookmakers in this language use');
    }
    foreach (glob("$GEN_ROOT/blueprints/*.json") as $f) {
        $sl = sx_json($f)['slug_locales'] ?? [];
        foreach ($sl['en'] ?? [] as $pid => $en) {
            $add("slug:$pid", ['en' => $en, 'ru' => $sl['ru'][$pid] ?? ''], 'addresses', 'a page address (URL slug)');
        }
    }
    return $out;
}

function gen_lang_hash(string $en): string
{
    return substr(md5($en), 0, 10);
}

/** Whether a built-in text of a built-in language is in the project's own files. */
function gen_lang_builtin(string $id, string $code): ?string
{
    global $GEN_ROOT;
    static $s = null;
    if (!isset(SX_LANG_BASE[$code])) {
        return null;
    }
    [$kind, $k] = explode(':', $id, 2);
    if ($kind === 'string') {
        $s ??= json_decode(file_get_contents("$GEN_ROOT/i18n/strings.json"), true);
        return $s[$k][$code] ?? null;
    }
    return $kind === 'phrase' && isset(GEN_RATING_TPL[$k]) ? (GEN_RATING_TPL[$k][$code] ?? null) : '—'; // the rest falls back inside the code for these languages
}

/** A finished text of a variation's parent language, to adapt; null when there is none (or the parent is English, the source). */
function gen_lang_parent_text(string $id, string $code): ?string
{
    $b = sx_lang_base($code);
    if ($b === $code || $b === 'en') {
        return null;
    }
    $t = sx_lang_files()[$b]['texts'][$id]['t'] ?? gen_lang_builtin($id, $b);
    return is_string($t) && $t !== '' && $t !== '—' ? $t : null;
}

/** Each text's state in a language: [id => [t, by, flag, state: ok | check | old | missing]]. */
function gen_lang_texts(string $code): array
{
    $have = sx_lang_files()[$code]['texts'] ?? [];
    $out = [];
    foreach (gen_lang_sources() as $id => $src) {
        $x = $have[$id] ?? null;
        $own = is_string($x['t'] ?? null) && $x['t'] !== '';
        $base = $own ? null : gen_lang_builtin($id, $code);
        if (!$own && $base === '—') {
            continue;
        }
        $t = $own ? $x['t'] : (string)$base;
        $out[$id] = ['t' => $t, 'by' => $own ? ($x['by'] ?? 'ai') : ($t !== '' ? 'base' : ''), 'flag' => $own ? ($x['flag'] ?? '') : '',
            'state' => $t === '' ? 'missing' : ($own && ($x['s'] ?? '') !== gen_lang_hash($src['en']) ? 'old' : ($own && !empty($x['flag']) ? 'check' : 'ok'))];
    }
    return $out;
}

function gen_lang_file(string $code): string
{
    global $GEN_ROOT;
    return "$GEN_ROOT/i18n/added/$code.json";
}

/** Changes a language's file: $fn(data) returns the new data (null deletes it). One writer at a time. */
function gen_lang_update(string $code, callable $fn): void
{
    $file = gen_lang_file($code);
    $lock = gen_lock_open(sys_get_temp_dir() . "/satellite-generator-lang-$code.lock");
    flock($lock, LOCK_EX);
    try {
        $d = $fn(is_file($file) ? sx_json($file) : ['code' => $code, 'texts' => []]);
        if ($d === null) {
            @unlink($file);
        } else {
            ksort($d['texts']);
            gen_mkdir(dirname($file));
            $tmp = "$file.tmp";
            if (@file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n") === false || !@rename($tmp, $file)) {
                throw new RuntimeException("Cannot write $file. The folder i18n/added must be writable by the PHP user.");
            }
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    sx_lang_files(true);
}

/* ---------------------------------------------------------------- checks */

/**
 * What is wrong with a translation, or null. $hard: a text with it cannot be used (it would break the page or change a
 * fact); else it is only suspicious and kept, marked «to check», when a second try says the same.
 */
function gen_lang_problem(string $id, string $en, string $t, string $code, bool &$hard = false): ?string
{
    $hard = true;
    if (trim($t) === '') {
        return 'the translation is missing';
    }
    if (str_starts_with($id, 'slug:')) {
        return preg_match('~^[a-z0-9]+(-[a-z0-9]+)*(/\{item\})?$~', $t) && str_contains($en, '{item}') === str_contains($t, '{item}') ? null : 'a page address has lower-case Latin letters, digits and hyphens only, with /{item} at the end when the source has it';
    }
    $ph = function (string $s) {
        preg_match_all('/\{[\w-]+\}/', $s, $m);
        sort($m[0]);
        return $m[0];
    };
    if ($ph($en) !== $ph($t)) {
        return 'the {placeholders} differ: the source has ' . (implode(' ', $ph($en)) ?: 'none');
    }
    $tags = function (string $s) {
        preg_match_all('/<[^>]+>/', $s, $m);
        sort($m[0]);
        return $m[0];
    };
    if ($tags($en) !== $tags($t)) {
        return 'the HTML tags differ from the source';
    }
    if (!gen_tr_figures_ok($en, $t, [])) {
        return 'a number was changed, added or dropped';
    }
    if (!in_array(sx_lang_base($code), GEN_CYRILLIC_LANGS, true) && preg_match('/\p{Cyrillic}/u', $t) && !preg_match('/\p{Cyrillic}/u', $en)) {
        return 'it has Russian letters';
    }
    $hard = false;
    $a = mb_strlen(trim(preg_replace('/\{[\w-]+\}/', '', $en)));
    $b = mb_strlen(trim(preg_replace('/\{[\w-]+\}/', '', $t)));
    if ($b > ($a <= 20 ? $a * 2 + 8 : $a * 1.8)) {
        return "it is much longer than the source ($b characters instead of $a): the place in the layout is small";
    }
    if (trim($t) === trim($en) && sx_lang_base($code) !== 'en' && preg_match('/\p{L}{3}/u', preg_replace('/\{[\w-]+\}/', '', $en))) {
        return 'it is the same as the English text';
    }
    return null;
}

/* ---------------------------------------------------------------- the requests */

function gen_lang_system(string $code, array $d, string $market = ''): string
{
    $terms = '';
    foreach ($d['glossary'] ?? [] as $en => $t) {
        $terms .= "- $en: $t\n";
    }
    $b = sx_lang_base($code);
    return gen_prompt('language.system', ['base' => $b !== $code && $b !== 'en' ? sx_lang_for_ai($b) : '', 'target' => sx_lang_name($code), 'code' => sx_lang_base($code) !== $code ? sx_html_lang($code, '', []) : $code, 'note' => trim((string)($d['note'] ?? '')), 'terms' => rtrim($terms), 'market' => $market]);
}

/** The model's JSON answer, or [] when it is not JSON. */
function gen_lang_json($r): array
{
    if (!is_array($r)) {
        return [];
    }
    $j = trim((string)($r['text'] ?? ''));
    if (preg_match('/```(?:json)?\s*(.*?)```/s', $j, $m)) {
        $j = $m[1];
    }
    $a = json_decode($j, true);
    return is_array($a) ? $a : [];
}

/**
 * Translates items ([id => [en, ru, where]]): batches, checks, a second try with the reasons, a second reading.
 * $progress(done, step) is told after every answer; $save(id, text, flag) gets each finished text at once, so an
 * interrupted run keeps what it has. Returns [how many translated, how many could not be].
 */
function gen_lang_translate(string $code, array $d, array $items, string $market, callable $progress, callable $save): array
{
    $system = gen_lang_system($code, $d, $market);
    $meta = ['kind' => 'language'];
    $max = gen_vertex_max('tok_translate');
    $ask = function (array $ids, array $notes, string $step, callable $got) use ($items, $system, $meta, $max, $progress) {
        $calls = $keys = [];
        foreach (array_chunk($ids, GEN_LANG_BATCH) as $n => $chunk) {
            $texts = [];
            foreach ($chunk as $id) {
                $x = $items[$id];
                $texts[$id] = array_filter(['where' => $x['where'], ($x['lang'] ?? 'en') => $x['en'], 'ru' => isset($x['now']) ? '' : $x['ru'], 'now' => $x['now'] ?? '', 'problem' => $notes[$id] ?? ''], fn($v) => $v !== '');
            }
            $keys[$n] = $chunk;
            $calls[$n] = ['prompt' => gen_prompt('language.prompt', ['again' => $notes ? '1' : '', 'count' => count($chunk), 'texts' => json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]),
                'system' => $system, 'json' => true, 'max' => $max, 'meta' => $meta];
        }
        $progress(0, $step);
        $error = null;
        $fine = 0;
        gen_vertex_many($calls, null, null, function ($n, $r) use ($keys, $got, $progress, $step, &$error, &$fine) {
            if ($r instanceof Throwable) {
                $error = $r;
            } else {
                $fine++;
            }
            $a = gen_lang_json($r);
            foreach ($keys[$n] as $id) {
                $got($id, is_string($a[$id] ?? null) ? $a[$id] : '');
            }
            $progress(count($keys[$n]), $step);
        });
        if (!$fine && $error) { // nothing came back: a wrong key, no connection
            throw $error;
        }
    };
    $done = $bad = [];
    $take = function (string $id, string $t, bool $last) use ($items, $code, $save, &$done, &$bad) {
        $en = $items[$id]['en'];
        $t = trim($t);
        if ($t !== '' && preg_match('/^(\s*).*?(\s*)$/su', $en, $m)) { // « and » joins words: its spaces stay
            $t = $m[1] . $t . $m[2];
        }
        $hard = false;
        $why = gen_lang_problem($id, $en, $t, $code, $hard);
        $same = $why !== null && !$hard && trim($t) === trim($en);
        if ($why === null || $last && !$hard) {
            $flag = $why !== null && !$same ? $why : ''; // the same word twice («App», «RTP»): meant so
            $done[$id] = $t;
            unset($bad[$id]);
            $save($id, $t, $flag);
        } else {
            $bad[$id] = $t === '' ? $why : "«{$t}»: $why";
        }
    };
    $ask(array_keys($items), [], 'translate', fn($id, $t) => $take($id, $t, false));
    for ($try = 1; $bad && $try <= 2; $try++) {
        $ask(array_keys($bad), $bad, 'retry', fn($id, $t) => $take($id, $t, true));
    }
    // the second reading: only what it would change comes back, and only what passes the checks is taken
    $calls = $keys = [];
    foreach (array_chunk(array_keys($done), GEN_LANG_BATCH * 2) as $n => $chunk) {
        $rows = [];
        foreach ($chunk as $id) {
            $rows[$id] = array_filter(['where' => $items[$id]['where'], ($items[$id]['lang'] ?? 'en') => $items[$id]['en'], 'translation' => trim($done[$id])], fn($v) => $v !== '');
        }
        $keys[$n] = $chunk;
        $calls[$n] = ['prompt' => gen_prompt('language.review', ['texts' => json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]), 'system' => $system, 'json' => true, 'max' => $max, 'meta' => $meta];
    }
    if ($calls) {
        $progress(0, 'review');
        gen_vertex_many($calls, null, null, function ($n, $r) use ($keys, $items, $code, $save, $progress, &$done) {
            foreach (gen_lang_json($r) as $id => $t) {
                if (!is_string($t) || !in_array($id, $keys[$n], true) || str_starts_with($id, 'slug:') || trim($t) === trim($done[$id])) {
                    continue;
                }
                preg_match('/^(\s*).*?(\s*)$/su', $items[$id]['en'], $m);
                $t = $m[1] . trim($t) . $m[2];
                if (gen_lang_problem($id, $items[$id]['en'], $t, $code) === null) {
                    $done[$id] = $t;
                    $save($id, $t, '');
                }
            }
            $progress(count($keys[$n]), 'review');
        });
    }
    return [count($done), count($bad)];
}

/* ---------------------------------------------------------------- markets */

/** A market's texts per language as items to translate: ["compliance/age_notice" => [en, ru, where, lang]]. */
function gen_lang_market_items(array $m, string $code = ''): array
{
    $b = sx_lang_base($code);
    $b = $b !== $code ? $b : ''; // a variation adapts its parent language's text where the market has one
    $from = in_array('en', $m['locales'] ?? [], true) || isset($m['compliance']['license_line']['en']) ? 'en' : ($m['default_locale'] ?? ($m['locales'][0] ?? 'en'));
    $say = ['license_line' => 'the licence line in the footer', 'regulator_default' => 'who issued the licence, put in place of {regulator}', 'license_short' => 'a short licence label', 'age_notice' => 'the age notice',
        'taglines' => 'a responsible-gambling message', 'self_exclusion' => 'about self-exclusion', 'helpline' => 'the help line'];
    $out = [];
    $add = function (string $id, $map, string $w) use (&$out, $from, $b) {
        $v = is_array($map) ? ($map[$from] ?? null) : null;
        foreach (is_array($v) ? $v : ['' => $v] as $i => $t) {
            if (is_string($t) && trim($t) !== '') {
                $ru = $from === 'ru' ? '' : ($map['ru'] ?? '');
                $out[$id . ($i === '' ? '' : "/$i")] = ['en' => $t, 'ru' => (string)(is_array($ru) ? ($ru[$i] ?? '') : $ru), 'where' => $w, 'lang' => $from];
                $now = $b !== '' && $b !== $from && is_array($map) ? ($map[$b] ?? null) : null;
                $now = is_array($now) ? ($now[$i] ?? null) : $now;
                if (is_string($now) && $now !== '') {
                    $out[$id . ($i === '' ? '' : "/$i")]['now'] = $now;
                }
            }
        }
    };
    foreach ($m['compliance'] ?? [] as $k => $map) {
        if ($k[0] !== '_') {
            $add("compliance/$k", $map, $say[$k] ?? "a compliance text ($k)");
        }
    }
    $add('short_label', $m['short_label'] ?? null, 'the country’s name');
    return $out;
}

/** The language put into a market with its translated texts. The history keeps the version before (Markets → History). */
function gen_lang_market_save(string $id, string $code, array $texts, bool $main): ?string
{
    $m = sx_json(gen_market_file($id));
    foreach ($texts as $path => $t) {
        $ref = &$m;
        $p = explode('/', $path);
        $i = isset($p[2]) ? (int)$p[2] : null;
        foreach (array_merge(array_slice($p, 0, 2), [$code]) as $k) {
            $ref = &$ref[$k];
        }
        if ($i !== null) {
            $ref = is_array($ref) ? $ref : [];
            $ref[$i] = $t;
        } else {
            $ref = $t;
        }
        unset($ref);
    }
    foreach (['taglines'] as $k) {
        if (isset($m['compliance'][$k][$code])) {
            ksort($m['compliance'][$k][$code]);
            $m['compliance'][$k][$code] = array_values($m['compliance'][$k][$code]);
        }
    }
    if (!in_array($code, $m['locales'], true)) {
        $m['locales'][] = $code;
    }
    if (is_array($m['html_lang'] ?? null)) {
        $m['html_lang'][$code] ??= sx_html_lang($code, $id, []);
    }
    if ($main) {
        $m['default_locale'] = $code;
    }
    if ($err = gen_market_validate($m, gen_market_pages())) {
        return implode(' ', array_map(fn($k, $v) => "$k: $v", array_keys($err), $err));
    }
    gen_market_write($id, $m, null, 'language ' . $code . ' added');
    return null;
}

/* ---------------------------------------------------------------- runs */

function gen_lang_runs(PDO $db): void
{
    static $done = false;
    if (!$done) {
        $db->exec('CREATE TABLE IF NOT EXISTS lang_runs (code TEXT PRIMARY KEY, run TEXT NOT NULL)');
        $done = true;
    }
}

function gen_lang_run(PDO $db, string $code): ?array
{
    gen_lang_runs($db);
    $q = $db->prepare('SELECT run FROM lang_runs WHERE code = ?');
    $q->execute([$code]);
    $v = $q->fetchColumn();
    $q->closeCursor();
    return $v ? json_decode($v, true) : null;
}

function gen_lang_run_save(PDO $db, string $code, array $run): void
{
    gen_lang_runs($db);
    gen_db_write($db->prepare('INSERT OR REPLACE INTO lang_runs (code, run) VALUES (?, ?)'), [$code, json_encode($run, JSON_UNESCAPED_UNICODE)]);
}

function gen_lang_busy(?array $run): bool
{
    return in_array($run['state'] ?? '', ['queued', 'running'], true);
}

function gen_lang_lock(): string
{
    return sys_get_temp_dir() . '/satellite-generator-languages.lock';
}

function gen_lang_spawn(): void
{
    $cmd = gen_php_cmd() . ' ' . escapeshellarg(__DIR__ . '/langjob.php') . ' >> ' . escapeshellarg(gen_log_file('languages.log')) . ' 2>&1';
    if (PHP_OS_FAMILY === 'Windows') {
        pclose(popen('start "" /B cmd /c "' . $cmd . '"', 'r'));
    } else {
        exec($cmd . ' &');
    }
}

/** A queued or running translation while no run is alive (it died with the server): started again; it goes on with what is missing. */
function gen_lang_heal(PDO $db): void
{
    gen_lang_runs($db);
    $busy = array_filter($db->query('SELECT run FROM lang_runs')->fetchAll(), fn($r) => gen_lang_busy(json_decode($r['run'], true)));
    if ($busy) {
        $h = @fopen(gen_lang_lock(), 'c');
        if ($h && flock($h, LOCK_EX | LOCK_NB)) {
            flock($h, LOCK_UN);
            fclose($h);
            gen_lang_spawn();
        }
    }
}

/** Queues a translation: $what: mode (missing | all | ids | none), ids, markets, main. */
function gen_lang_queue(PDO $db, string $code, array $what): void
{
    gen_lang_run_save($db, $code, $what + ['mode' => 'missing', 'ids' => [], 'markets' => [], 'main' => false, 'state' => 'queued', 'at' => gen_now(), 'done' => 0, 'total' => 0, 'step' => '']);
    gen_lang_spawn();
}

/** The worker: every queued language, one after another. */
function gen_lang_work(): void
{
    $db = gen_db();
    gen_lang_runs($db);
    while (true) {
        $next = null;
        foreach ($db->query('SELECT code, run FROM lang_runs')->fetchAll() as $r) {
            $run = json_decode($r['run'], true);
            if (gen_lang_busy($run)) {
                $next = [$r['code'], $run];
                break;
            }
        }
        if (!$next) {
            return;
        }
        [$code, $run] = $next;
        try {
            $run = gen_lang_do($db, $code, $run);
        } catch (Throwable $e) {
            fwrite(STDERR, date('c') . " $code: $e\n");
            $run = ['state' => 'error', 'error' => $e->getMessage()] + (gen_lang_run($db, $code) ?? $run);
        }
        gen_lang_run_save($db, $code, $run);
    }
}

function gen_lang_do(PDO $db, string $code, array $run): array
{
    $src = gen_lang_sources();
    $texts = gen_lang_texts($code);
    $resumed = $run['state'] === 'running'; // a run that died: only what it had not done yet
    $ids = array_values(array_filter(array_keys($texts), fn($id) => match ($run['mode']) {
        'ids' => in_array($id, $run['ids'], true),
        'none' => false,
        // a page address is translated once: a new one would move the pages of built sites. Texts edited by hand stay
        'all' => $texts[$id]['state'] === 'missing' || !$resumed && $texts[$id]['by'] !== 'user' && !str_starts_with($id, 'slug:'),
        default => $texts[$id]['state'] === 'missing' || $texts[$id]['state'] === 'old' && $texts[$id]['by'] !== 'user',
    }));
    $markets = array_values(array_filter($run['markets'], fn($m) => is_file(gen_market_file($m))));
    $mk = [];
    foreach ($markets as $m) {
        $mk[$m] = gen_lang_market_items(sx_json(gen_market_file($m)), $code);
    }
    $run = ['state' => 'running', 'total' => count($ids) + array_sum(array_map('count', $mk)), 'done' => 0, 'read' => 0, 'step' => 'terms', 'failed' => 0, 'started' => gen_now(), 'warnings' => []] + $run;
    $put = function () use ($db, $code, &$run) {
        gen_lang_run_save($db, $code, $run);
    };
    $put();
    $d = sx_lang_files()[$code] ?? [];
    if (empty($d['glossary']) && $run['total'] > 5) { // the main words first, so all batches use the same ones
        $r = gen_vertex_generate(gen_prompt('language.terms', ['terms' => json_encode(GEN_LANG_TERMS, JSON_UNESCAPED_UNICODE)]), gen_lang_system($code, $d), true, gen_vertex_max('tok_translate'), null, ['kind' => 'language']);
        $g = array_filter(array_intersect_key(gen_lang_json($r), array_flip(GEN_LANG_TERMS)), fn($t) => is_string($t) && trim($t) !== '');
        gen_lang_update($code, fn($x) => ['glossary' => $g] + $x);
        $d = sx_lang_files()[$code];
    }
    $progress = function (int $n, string $step) use (&$run, $put) {
        if ($step === 'translate') {
            $run['done'] += $n;
        } elseif ($step === 'review') {
            $run['read'] += $n;
        }
        $run['step'] = $step;
        $put();
    };
    if ($ids) {
        $run['step'] = 'translate';
        $put();
        $wait = [];
        $flush = function () use (&$wait, $code) { // written per answer, not per text
            if ($wait) {
                $w = $wait;
                $wait = [];
                gen_lang_update($code, fn($x) => ['texts' => $w + $x['texts']] + $x);
            }
        };
        $items = array_intersect_key($src, array_flip($ids));
        foreach ($items as $id => $x) {
            $now = gen_lang_parent_text($id, $code);
            if ($now !== null) {
                $items[$id]['now'] = $now;
            }
        }
        [, $bad] = gen_lang_translate($code, $d, $items, '', function (int $n, string $step) use ($progress, $flush) {
            $flush();
            $progress($n, $step);
        }, function (string $id, string $t, string $flag) use (&$wait, $src) {
            $wait[$id] = array_filter(['t' => $t, 's' => gen_lang_hash($src[$id]['en']), 'by' => 'ai', 'flag' => $flag], fn($v) => $v !== '');
        });
        $flush();
        $run['failed'] += $bad;
    }
    foreach ($mk as $m => $items) {
        $got = [];
        $name = sx_json(gen_market_file($m))['name'] ?? strtoupper($m);
        [, $bad] = gen_lang_translate($code, $d, $items, is_array($name) ? ($name['en'] ?? reset($name)) : $name, $progress, function (string $id, string $t) use (&$got) {
            $got[$id] = $t;
        });
        $err = gen_lang_market_save($m, $code, $got, !empty($run['main']));
        if ($err !== null) {
            $run['warnings'][] = strtoupper($m) . ": $err";
        }
        $run['failed'] += $bad;
    }
    return ['state' => 'done', 'step' => '', 'finished' => gen_now()] + $run;
}

/* ---------------------------------------------------------------- API: /generator/api/languages */

/** Where a language is used: markets that have it and jobs with it among their languages. */
function gen_lang_usage(PDO $db, string $code): array
{
    $mk = array_keys(array_filter(gen_market_files(), fn($m) => in_array($code, $m['locales'] ?? [], true)));
    $jobs = [];
    foreach ($db->query('SELECT id, name, spec FROM jobs')->fetchAll() as $j) {
        foreach ((json_decode((string)$j['spec'], true) ?: [])['langs']['list'] ?? [] as $x) {
            if (($x['lang'] ?? '') === $code) {
                $jobs[] = ['id' => (int)$j['id'], 'name' => $j['name']];
            }
        }
    }
    $tags = [];
    foreach ($mk as $id) {
        $tags = array_merge($tags, sx_lang_tag_warnings(gen_market_files()[$id] ?? sx_json(gen_market_file($id)), [$code]));
    }
    return ['markets' => $mk, 'jobs' => $jobs, 'tags' => $tags, 'variants' => array_values(array_filter(array_keys(sx_languages()), fn($c) => $c !== $code && sx_lang_base($c) === $code))];
}

function gen_lang_counts(array $texts): array
{
    $n = ['total' => count($texts), 'missing' => 0, 'old' => 0, 'check' => 0, 'ok' => 0];
    foreach ($texts as $x) {
        $n[$x['state']]++;
    }
    return $n;
}

function gen_languages_api(PDO $db, array $seg, string $method): void
{
    $ready = gen_vertex_ready(gen_vertex_settings());
    $code = $seg[1] ?? '';
    $sub = $seg[2] ?? '';
    $markets = fn() => array_map(fn($m) => ['id' => $m['id'], 'name' => is_array($m['name'] ?? null) ? reset($m['name']) : ($m['name'] ?? $m['id']), 'locales' => $m['locales'] ?? [], 'main' => $m['default_locale'] ?? ''], array_values(gen_market_files()));
    $needAi = 'Vertex AI is not connected. Add an API key or a service account in Settings → Vertex AI.';
    if ($code === '' && $method === 'GET') {
        gen_lang_heal($db);
        $list = [];
        $all = sx_languages();
        $order = array_flip(array_values(array_unique(array_map('sx_lang_base', array_map('strval', array_keys($all))))));
        uksort($all, fn($a, $b) => $order[sx_lang_base($a)] <=> $order[sx_lang_base($b)] ?: strlen($a) <=> strlen($b) ?: strcmp($a, $b)); // variations under their language
        foreach ($all as $c => $l) {
            $list[] = ['code' => $c, 'base' => sx_lang_base($c), 'tag_problem' => sx_lang_tag_problem($c)] + $l + ['counts' => gen_lang_counts(gen_lang_texts($c)), 'run' => gen_lang_run($db, $c), 'usage' => gen_lang_usage($db, $c)];
        }
        gen_json(['languages' => $list, 'offer' => array_diff_key(GEN_LANG_OFFER, sx_languages()), 'markets' => $markets(), 'ai' => $ready]);
        return;
    }
    if ($code === 'check' && $method === 'GET') { // is this language tag recognized (forms ask while it is typed)
        gen_json(['problem' => sx_lang_tag_problem(trim((string)($_GET['tag'] ?? '')))]);
        return;
    }
    if ($code === '' && $method === 'POST') { // add a language or a country's variation of one, and translate it
        $in = gen_body();
        $base = (string)($in['base'] ?? '');
        if ($base !== '') {
            $region = strtolower(trim((string)($in['region'] ?? '')));
            $c = "$base-$region";
            $tag = "$base-" . strtoupper($region);
            $p = sx_lang_tag_problem($tag);
            if (!isset(sx_languages()[$base]) || sx_lang_base($base) !== $base) {
                gen_json(['error' => 'No such language.'], 404);
                return;
            }
            if (!preg_match('/^[a-z]{2}$/', $region) || $p) {
                gen_json($p && $region !== '' ? ['error' => $p['msg'], 'args' => $p['args']] : ['error' => 'Choose a country, or type its two-letter code.'], 422);
                return;
            }
            if (gen_lang_busy(gen_lang_run($db, $base))) { // its texts are what the variation is adapted from
                gen_json(['error' => 'This language is being translated. Wait until it is done.'], 409);
                return;
            }
            $in['code'] = $c;
        }
        $c = strtolower(trim((string)($in['code'] ?? '')));
        $name = trim((string)($in['name'] ?? ''));
        $native = trim((string)($in['native'] ?? ''));
        $err = match (true) {
            $base === '' && !preg_match('/^[a-z]{2,3}$/', $c) => 'Use the two- or three-letter language code, e.g. "es".',
            isset(sx_languages()[$c]) => 'This language is already there.',
            in_array($c, GEN_LANG_RTL, true) => 'Languages written from right to left are not supported yet: the blocks’ layouts are made for left to right.',
            $name === '' || $native === '' => 'Give the language’s name in English and its own name.',
            !$ready => $needAi,
            default => null,
        };
        if ($err !== null) {
            gen_json(['error' => $err], 422);
            return;
        }
        $p = $base === '' ? sx_lang_tag_problem($c) : null;
        if ($p && empty($in['anyway'])) { // a code search engines do not read: only when the user says so
            gen_json(['error' => $p['msg'], 'args' => $p['args'], 'unrecognized' => true], 422);
            return;
        }
        gen_lang_update($c, fn() => ($base !== '' ? ['base' => $base] : []) + ['code' => $c, 'name' => mb_substr($name, 0, 60), 'native' => mb_substr($native, 0, 60), 'note' => mb_substr(trim((string)($in['note'] ?? '')), 0, 1000), 'added' => gen_now(), 'texts' => []]);
        $mk = array_values(array_intersect(array_filter((array)($in['markets'] ?? []), 'is_string'), array_keys(gen_market_files())));
        gen_lang_queue($db, $c, ['mode' => 'missing', 'markets' => $mk, 'main' => !empty($in['main'])]);
        gen_json(['ok' => true, 'code' => $c]);
        return;
    }
    $lang = sx_languages()[$code] ?? null;
    if (!$lang) {
        gen_json(['error' => 'No such language.'], 404);
        return;
    }
    $run = gen_lang_run($db, $code);
    if ($sub === 'state' && $method === 'GET') { // the progress bar
        gen_lang_heal($db);
        gen_json(['run' => $run, 'counts' => gen_lang_counts(gen_lang_texts($code))]);
        return;
    }
    if ($sub === '' && $method === 'GET') {
        gen_lang_heal($db);
        $src = gen_lang_sources();
        $texts = [];
        foreach (gen_lang_texts($code) as $id => $x) {
            $texts[] = ['id' => $id, 'en' => $src[$id]['en'], 'ru' => $src[$id]['ru'], 'group' => $src[$id]['group'], 'where' => $src[$id]['where']] + $x;
        }
        $d = sx_lang_files()[$code] ?? [];
        gen_json(['code' => $code, 'base' => sx_lang_base($code), 'base_native' => sx_lang_native(sx_lang_base($code)), 'tag_problem' => sx_lang_tag_problem($code),
            'variants' => (object)array_filter(GEN_LANG_VARIANTS[$code] ?? [], fn($k) => !isset(sx_languages()["$code-$k"]), ARRAY_FILTER_USE_KEY)] + $lang + ['note' => $d['note'] ?? '', 'glossary' => (object)($d['glossary'] ?? []), 'texts' => $texts, 'counts' => gen_lang_counts(gen_lang_texts($code)), 'run' => $run,
            'usage' => gen_lang_usage($db, $code), 'markets' => $markets(), 'ai' => $ready]);
        return;
    }
    if ($code === 'en') {
        gen_json(['error' => 'English is the source of every translation and is not changed here.'], 422);
        return;
    }
    if (gen_lang_busy($run)) {
        gen_json(['error' => 'This language is being translated. Wait until it is done.'], 409);
        return;
    }
    if ($sub === '' && $method === 'PUT') { // texts edited by hand, the style note
        $in = gen_body();
        $src = gen_lang_sources();
        $new = $err = [];
        foreach ((array)($in['texts'] ?? []) as $id => $t) {
            if (!isset($src[$id]) || !is_string($t)) {
                continue;
            }
            $hard = false;
            $why = gen_lang_problem($id, $src[$id]['en'], $t, $code, $hard);
            if ($why !== null && $hard) {
                $err[$id] = $why;
            } else {
                $new[$id] = ['t' => $t, 's' => gen_lang_hash($src[$id]['en']), 'by' => 'user'];
            }
        }
        if ($err) {
            gen_json(['error' => 'Some texts cannot be saved: ' . implode('; ', array_map(fn($id, $w) => '«' . $src[$id]['en'] . "»: $w", array_keys($err), $err))], 422);
            return;
        }
        gen_lang_update($code, function ($d) use ($new, $in) {
            $d['texts'] = $new + $d['texts'];
            if (is_string($in['note'] ?? null)) {
                $d['note'] = mb_substr(trim($in['note']), 0, 1000);
            }
            return $d;
        });
        gen_json(['ok' => true, 'saved' => count($new)]);
        return;
    }
    if ($sub === 'run' && $method === 'POST') { // translate: missing, all, the texts named, or for markets
        if (!$ready) {
            gen_json(['error' => $needAi], 422);
            return;
        }
        $in = gen_body();
        $mode = in_array($in['mode'] ?? '', ['missing', 'all', 'ids', 'none'], true) ? $in['mode'] : 'missing';
        if ($mode === 'all' && !$lang['added']) {
            gen_json(['error' => 'The built-in languages are translated by hand: only their missing texts are translated here.'], 422);
            return;
        }
        $mk = array_values(array_intersect(array_filter((array)($in['markets'] ?? []), 'is_string'), array_keys(gen_market_files())));
        if ($mode === 'none' && !$mk) {
            gen_json(['error' => 'Choose a market.'], 422);
            return;
        }
        gen_lang_queue($db, $code, ['mode' => $mode, 'ids' => array_values(array_filter((array)($in['ids'] ?? []), 'is_string')), 'markets' => $mk, 'main' => !empty($in['main'])]);
        gen_json(['ok' => true]);
        return;
    }
    if ($sub === '' && $method === 'DELETE') {
        if (!$lang['added']) {
            gen_json(['error' => 'A built-in language cannot be deleted.'], 422);
            return;
        }
        $u = gen_lang_usage($db, $code);
        if ($u['variants']) {
            gen_json(['error' => 'Delete its variations first.'], 409);
            return;
        }
        if ($u['markets'] || $u['jobs']) {
            gen_json(['error' => 'This language is in use: ' . implode(', ', array_filter([$u['markets'] ? 'markets ' . strtoupper(implode(', ', $u['markets'])) : '', $u['jobs'] ? count($u['jobs']) . ' job(s)' : ''])) . '. Remove it there first.'], 409);
            return;
        }
        gen_lang_update($code, fn() => null);
        $db->prepare('DELETE FROM lang_runs WHERE code = ?')->execute([$code]);
        gen_json(['ok' => true]);
        return;
    }
    gen_json(['error' => 'Not found.'], 404);
}
