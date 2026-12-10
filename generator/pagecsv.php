<?php
/**
 * A job's pages from a CSV file: each row sets one page of one site — its SEO title, meta description, H1 (the top
 * block's heading) and main text — and the site's domain. Columns, in this order or named in a header row:
 *   site name (the site's id, e.g. j59-casinos-01), domain, language (multi-language jobs; empty: the main one),
 *   slug (the page's address: «home» or «/» for the home page), seo title, seo description, h1, content (HTML).
 * Site name, domain and slug are required; an empty cell leaves that value as it is. The file is checked whole
 * first: with any mistake nothing is saved, and every mistake is listed with its line.
 *
 * Stored per site (sites.page_seo): {page id: {title, description, h1}, "@<lang>": {page id: {…}}}, like the main text.
 */

const GEN_PCSV_COLS = ['site', 'domain', 'lang', 'slug', 'title', 'description', 'h1', 'content'];
const GEN_PCSV_NAMES = [ // header names (lower case) → column
    'site name' => 'site', 'site' => 'site', 'site id' => 'site', 'сайт' => 'site', 'название сайта' => 'site',
    'domain' => 'domain', 'домен' => 'domain',
    'language' => 'lang', 'lang' => 'lang', 'язык' => 'lang',
    'slug' => 'slug', 'url' => 'slug', 'page' => 'slug', 'страница' => 'slug',
    'seo title' => 'title', 'title' => 'title', 'meta title' => 'title',
    'seo description' => 'description', 'meta description' => 'description', 'description' => 'description',
    'h1' => 'h1',
    'content' => 'content', 'main content' => 'content', 'main text' => 'content', 'text' => 'content', 'текст' => 'content',
];
const GEN_PCSV_MAX = ['title' => 300, 'description' => 1000, 'h1' => 300];

/** The stored page settings: ['' => [page id => [title, description, h1]], lang => […]]. */
function gen_pseo_parse(?string $raw): array
{
    $out = ['' => []];
    foreach (json_decode((string)$raw, true) ?: [] as $k => $v) {
        if (!is_array($v)) {
            continue;
        }
        if (str_starts_with((string)$k, '@')) {
            $out[substr($k, 1)] = array_filter($v, 'is_array');
        } else {
            $out[''][$k] = $v;
        }
    }
    return $out;
}

function gen_pseo_store(array $t): ?string
{
    $out = $t[''] ?? [];
    foreach ($t as $lang => $pages) {
        if ($lang !== '' && $pages) {
            $out['@' . $lang] = $pages;
        }
    }
    return $out ? json_encode($out, JSON_UNESCAPED_UNICODE) : null;
}

/** The CSV's rows: [[line number, [column => value]], …], or a string error. */
function gen_pcsv_rows(string $text)
{
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    if (!mb_check_encoding($text, 'UTF-8')) { // Excel on Russian Windows saves CSV in Windows-1251
        $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1251');
    }
    if (trim($text) === '') {
        return 'The file is empty.';
    }
    $first = strtok($text, "\n");
    $sep = ',';
    foreach ([';', "\t"] as $s) {
        if (substr_count($first, $s) > substr_count($first, $sep)) {
            $sep = $s;
        }
    }
    $f = fopen('php://memory', 'r+');
    fwrite($f, $text);
    rewind($f);
    $rows = [];
    $line = 1;
    $map = null;
    while (($r = fgetcsv($f, 0, $sep, '"', '')) !== false) {
        $at = $line;
        foreach ($r as $cell) {
            $line += substr_count((string)$cell, "\n"); // a quoted cell over several lines
        }
        $line++;
        if ($r === [null] || !array_filter($r, fn($c) => trim((string)$c) !== '')) {
            continue; // an empty line
        }
        if ($map === null) {
            $names = array_map(fn($c) => mb_strtolower(trim((string)$c)), $r);
            if (in_array('slug', $names, true) || count(array_intersect($names, array_keys(GEN_PCSV_NAMES))) >= 3) { // a header row: columns by name
                $map = [];
                foreach ($names as $i => $n) {
                    if (isset(GEN_PCSV_NAMES[$n])) {
                        $map[$i] = GEN_PCSV_NAMES[$n];
                    }
                }
                continue;
            }
            $map = GEN_PCSV_COLS; // no header: the columns in their order
        }
        $row = array_fill_keys(GEN_PCSV_COLS, '');
        foreach ($map as $i => $col) {
            $row[$col] = trim((string)($r[$i] ?? ''));
        }
        $rows[] = [$at, $row];
    }
    fclose($f);
    return $rows ?: 'The file has no rows.';
}

/** A slug as written in the file, for comparing: «/», «home», «/payments/», «payments.html» → «», «», «payments», «payments». */
function gen_pcsv_slug(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('#^https?://[^/]+#', '', $s);
    $s = trim(preg_replace('#(/index)?\.html?$#', '', $s), '/');
    $s = preg_replace('#/index$#', '', $s);
    return $s === 'home' || $s === 'index' ? '' : $s;
}

/**
 * Checks the file against the job and, when it has no mistakes, saves it and rebuilds the sites it changes.
 * Returns ['errors' => [[line, message with {0}…, [values]], …]] or ['ok' => true, 'rows' => n, 'sites' => [ids], 'images' => [[line, problem], …]].
 */
function gen_pcsv_apply(int $jobId, string $text): array
{
    $db = gen_db();
    $job = $db->prepare('SELECT * FROM jobs WHERE id = ?');
    $job->execute([$jobId]);
    $job = $job->fetch() ?: throw new RuntimeException('No such job.');
    $spec = json_decode((string)$job['spec'], true) ?: [];
    $rows = gen_pcsv_rows($text);
    if (is_string($rows)) {
        return ['errors' => [[0, $rows, []]]];
    }
    $langs = array_keys(gen_job_langs($spec)); // the main one first; none on one-language jobs
    $mainLang = $langs[0] ?? (sx_json($GLOBALS['GEN_ROOT'] . "/markets/{$job['market']}.json")['default_locale'] ?? '');
    $q = $db->prepare('SELECT id, status, domain, main_text, page_seo FROM sites WHERE job_id = ?');
    $q->execute([$jobId]);
    $sites = [];
    foreach ($q->fetchAll() as $s) {
        $sites[strtolower($s['id'])] = $s;
    }
    $errors = $seen = $domains = $pagesOf = [];
    $plan = []; // [site id => [domain, [lang => [page id => seo]], [lang => [page id => html]], [[line, html]]]]
    foreach ($rows as [$line, $r]) {
        $err = function (string $m, ...$args) use (&$errors, $line) { $errors[] = [$line, $m, array_map('strval', $args)]; }; // a message with {0}, {1}… and its values (the page translates it)
        if ($r['site'] === '' || $r['domain'] === '' || $r['slug'] === '') {
            $err('Site name, domain and slug are required.');
            continue;
        }
        $site = $sites[strtolower($r['site'])] ?? null;
        if (!$site) {
            $err('This job has no site «{0}».', $r['site']);
            continue;
        }
        $id = $site['id'];
        if ($site['status'] !== 'built') {
            $err('«{0}» is not built yet.', $id);
            continue;
        }
        $domain = gen_domain_clean($r['domain']);
        if (!$domain) {
            $err('«{0}» is not a domain: write it like example.com.', $r['domain']);
            continue;
        }
        if (isset($domains[$id]) && $domains[$id] !== $domain) {
            $err('«{0}» has two domains in the file: {1} and {2}.', $id, $domains[$id], $domain);
            continue;
        }
        $domains[$id] = $domain;
        $lang = strtolower($r['lang']);
        if ($lang !== '' && $lang !== $mainLang && !in_array($lang, $langs, true)) {
            $langs ? $err('This job’s languages are {0}; «{1}» is not one of them.', implode(', ', $langs), $r['lang']) : $err('This job has one language ({0}); leave the language empty.', $mainLang);
            continue;
        }
        $key = $lang === '' || $lang === $mainLang ? '' : $lang; // the main language's values are stored at the top
        $pagesOf[$id] ??= gen_site_page_list($id);
        $want = gen_pcsv_slug($r['slug']);
        $page = null;
        foreach ($pagesOf[$id] as $p) {
            if (gen_pcsv_slug($p['file']) === $want || ($want === '' && $p['id'] === 'home')) {
                $page = $p['id'];
                break;
            }
        }
        if ($page === null) {
            $err('«{0}» has no page «{1}». Its pages: {2}.', $id, $r['slug'], implode(', ', array_map(fn($p) => gen_pcsv_slug($p['file']) ?: 'home', $pagesOf[$id])));
            continue;
        }
        $dup = "$id|$key|$page";
        if (isset($seen[$dup])) {
            $err('The same page as on line {0} («{1}», {2}).', $seen[$dup], $id, ($want ?: 'home') . ($key !== '' ? ", $key" : ''));
            continue;
        }
        $seen[$dup] = $line;
        if ($r['h1'] !== '' && ($spec['h1'] ?? 'top') === 'text') {
            $err('H1 can be set only when the job’s «Page H1» is «The top block’s heading»: this job takes the H1 from the main text (write it there as <h1>).');
            continue;
        }
        foreach (GEN_PCSV_MAX as $k => $max) {
            if (mb_strlen($r[$k]) > $max) {
                $err('{0} is too long: {1} characters at most.', ['title' => 'SEO title', 'description' => 'SEO description', 'h1' => 'H1'][$k], $max);
                continue 2;
            }
        }
        if (strlen($r['content']) > 300000) {
            $err('The content is too long (300 KB at most).');
            continue;
        }
        $plan[$id] ??= [$domain, [], [], []];
        $plan[$id][0] = $domain;
        $seo = array_filter(['title' => $r['title'], 'description' => $r['description'], 'h1' => $r['h1']], fn($v) => $v !== '');
        if ($seo) {
            $plan[$id][1][$key][$page] = $seo;
        }
        if ($r['content'] !== '') {
            $plan[$id][2][$key][$page] = $r['content'];
            $plan[$id][3][] = [$line, $r['content']];
        }
    }
    if ($errors) {
        return ['errors' => $errors];
    }
    if (in_array($job['status'], ['planned', 'queued', 'running', 'checking'], true)) {
        return ['errors' => [[0, 'The job is still building. Upload the file when it is done.', []]]];
    }
    $images = [];
    foreach ($plan as $id => [, , , $texts]) { // the content's pictures, downloaded to be kept with the site
        foreach ($texts as [$line, $html]) {
            foreach (gen_mt_fetch_images($html) as $p) {
                $images[] = [$line, $p];
            }
        }
    }
    $set = $db->prepare('UPDATE sites SET domain = ?, page_seo = ?, main_text = ? WHERE id = ?');
    $changed = [];
    foreach ($plan as $id => [$domain, $seo, $texts]) {
        $site = $sites[strtolower($id)];
        $curSeo = gen_pseo_parse($site['page_seo']);
        foreach ($seo as $key => $pages) {
            foreach ($pages as $page => $v) {
                $curSeo[$key][$page] = $v + ($curSeo[$key][$page] ?? []); // the file's values, the others kept
            }
        }
        $curText = gen_mt_parse($site['main_text']);
        foreach ($texts as $key => $pages) {
            foreach ($pages as $page => $html) {
                $curText[$key][$page] = $html;
            }
        }
        $new = [$domain, gen_pseo_store($curSeo), gen_mt_store($curText)];
        $oldText = gen_mt_parse($site['main_text']);
        array_walk_recursive($oldText, function (&$v) { $v = trim($v); }); // the file's cells are read trimmed
        if ($new === [$site['domain'], $site['page_seo'], gen_mt_store($oldText)]) {
            continue; // nothing new for this site (e.g. the template uploaded as it was downloaded)
        }
        gen_db_write($set, [...$new, $id]);
        $changed[] = $id;
    }
    if ($changed) {
        gen_refresh_job($jobId, $changed); // pages written again, design kept
    }
    return ['ok' => true, 'rows' => count($rows), 'sites' => $changed, 'images' => $images];
}

/**
 * The job's CSV template: a header row, then a row for every page of every built site (and each of its other
 * languages), with the site, its domain, the language and the slug filled in, and the values set before (by a CSV or
 * the main text editor). Uploaded as it is, it changes nothing; a site without a domain needs one first.
 */
function gen_pcsv_template(int $jobId): string
{
    $db = gen_db();
    $job = $db->prepare('SELECT spec FROM jobs WHERE id = ?');
    $job->execute([$jobId]);
    $spec = json_decode((string)($job->fetchColumn() ?: ''), true) ?: [];
    $langs = array_keys(gen_job_langs($spec)); // the main one first; none on one-language jobs
    $q = $db->prepare("SELECT id, domain, main_text, page_seo FROM sites WHERE job_id = ? AND status = 'built' ORDER BY n, id");
    $q->execute([$jobId]);
    $f = fopen('php://memory', 'r+');
    fwrite($f, "\xEF\xBB\xBF"); // UTF-8 mark: Excel then reads the Cyrillic right
    fputcsv($f, ['site name', 'domain', 'language', 'slug', 'seo title', 'seo description', 'h1', 'content'], ',', '"', '');
    foreach ($q->fetchAll() as $s) {
        $seo = gen_pseo_parse($s['page_seo']);
        $text = gen_mt_parse($s['main_text']);
        foreach ($langs ?: [''] as $i => $lang) {
            $key = $i === 0 ? '' : $lang;
            foreach (gen_site_page_list($s['id']) as $p) {
                $v = $seo[$key][$p['id']] ?? [];
                fputcsv($f, [$s['id'], (string)$s['domain'], $lang, gen_pcsv_slug($p['file']) ?: 'home', $v['title'] ?? '', $v['description'] ?? '', $v['h1'] ?? '',
                    $text[$key][$p['id']] ?? ''], ',', '"', '');
            }
        }
    }
    rewind($f);
    $out = stream_get_contents($f);
    fclose($f);
    return $out;
}
