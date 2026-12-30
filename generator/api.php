<?php
/** Generator JSON API, routed from generator/index.php: /generator/api/<path>. */

// PHP's own errors never go into the answer as HTML (the app would only see "not valid JSON"): they go to the server
// log, and a fatal error or an uncaught exception comes back as JSON {error} with its message, file and line.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e) {
    error_log('Generator API: ' . $e);
    gen_api_fail(get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
});
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        gen_api_fail('PHP error: ' . $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')');
    }
});
function gen_api_fail(string $msg): void
{
    while (ob_get_level()) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['error' => $msg, 'server_error' => true], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
}
foreach (['pdo_sqlite', 'mbstring'] as $ext) { // without these nothing works; say which one, before the first call fails
    if (!extension_loaded($ext)) {
        gen_api_fail("The server's PHP is missing the $ext extension (install php-" . ($ext === 'pdo_sqlite' ? 'sqlite3' : 'mbstring') . ' and restart PHP).');
        exit;
    }
}
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/diff.php';
require_once __DIR__ . '/briefs.php';
require_once __DIR__ . '/export.php';
require_once __DIR__ . '/projectfiles.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/brandfacts.php';

/** Quick refresh: the built sites of a job (or only $siteIds) get their pages written again from their plans, with the
 *  current brand data, licence and AI text, and new first-screen pictures; no checks or re-planning. Returns the count. */
function gen_refresh_job(int $jobId, ?array $siteIds = null): int
{
    $db = gen_db();
    $j = $db->prepare('SELECT market, spec FROM jobs WHERE id = ?');
    $j->execute([$jobId]);
    $row = $j->fetch() ?: throw new RuntimeException('No such job.');
    gen_job_brands_reload($jobId);
    $q = $db->prepare("SELECT id FROM sites WHERE job_id = ? AND status IN ('built', 'failed', 'refresh')"); // 'refresh': left waiting by a refresh the busy database cut short
    $q->execute([$jobId]);
    $ids = array_column($q->fetchAll(), 'id');
    if ($siteIds !== null) {
        $ids = array_values(array_intersect($ids, $siteIds));
    }
    $set = $db->prepare("UPDATE sites SET status = 'refresh', error = NULL WHERE id = ?");
    foreach ($ids as $id) {
        $set->execute([$id]);
    }
    $db->prepare('UPDATE jobs SET outdated = 0' . ($ids ? ", status = 'planned'" : '') . ' WHERE id = ?')->execute([$jobId]);
    if ($ids) {
        gen_spawn($jobId);
    }
    return count($ids);
}

/** Rebuild every site of a job with the same plans and the current engine (and brand data, made again). */
function gen_rebuild_job(int $jobId): void
{
    $db = gen_db();
    $j = $db->prepare('SELECT market, spec FROM jobs WHERE id = ?');
    $j->execute([$jobId]);
    $row = $j->fetchAll()[0] ?? throw new RuntimeException('No such job.');
    $spec = json_decode($row['spec'], true);
    if (gen_user_brands($spec)) { // brand data is placeholder data: re-created with the current generator, same ids
        gen_materialise_brands($spec['brands'], $row['market'], $jobId, $spec['copy'] ?? 'demo', $spec['colors']['primary'] ?? '');
        $rivals = gen_job_rivals($spec, $jobId); // and the rivals of casino rankings (named competitors, else made-up ones)
        $spec['sample_ids'] = $rivals ? gen_materialise_brands($rivals, $row['market'], $jobId, $spec['copy'] ?? 'demo') : [];
        $db->prepare('UPDATE jobs SET spec = ? WHERE id = ?')->execute([json_encode($spec, JSON_UNESCAPED_UNICODE), $jobId]);
    }
    $db->prepare("UPDATE sites SET status = 'planned', error = NULL, mobile = NULL WHERE job_id = ?")->execute([$jobId]);
    $db->prepare("UPDATE jobs SET status = 'planned', outdated = 0 WHERE id = ?")->execute([$jobId]); // the page polls from now on; it shows the project's licence again
    gen_spawn($jobId);
}

function gen_json($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function gen_body(): array
{
    return json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
}

/** Start the worker for a job in the background. */

function gen_site_row(array $s, array $cat): array
{
    global $GEN_ROOT;
    static $ops = null;
    $ops ??= sx_brand_data($GEN_ROOT, 'operators.json');
    $warnings = json_decode($s['warnings'] ?: '[]', true);
    $blocks = $notes = $promo = [];
    foreach ($warnings as $w) { // "page : Override: ..." = a market block the user built through; shown once per site
        if (preg_match("/^(?:[\w-]+ : )?Override: Promotion type '(\w+)' is \w+ in market '(\w+)'/", $w, $m)) {
            $promo[$m[2]][$m[1]] = true;
        } elseif (preg_match('/^(?:[\w-]+ : )?Override: (.*)$/s', $w, $m)) {
            $blocks[$m[1]] = true;
        } else {
            $notes[] = $w;
        }
    }
    foreach ($promo as $mk => $types) {
        $blocks["Offers market '$mk' does not allow are shown anyway: " . str_replace('_', ' ', implode(', ', array_keys($types))) . '.'] = true;
    }
    $choice = json_decode($s['choice'], true);
    $plan = json_decode($s['plan'], true);
    $labels = [];
    foreach ($choice as $axis => $o) {
        $meaningful = isset($cat[$s['type']]['axes'][$axis]);
        $labels[] = ['axis' => $axis, 'option' => $o, 'label' => $meaningful ? ($cat[$s['type']]['axes'][$axis]['options'][$o] ?? $o) : "$axis: $o", 'auto' => !$meaningful];
    }
    return ['id' => $s['id'], 'type' => $s['type'], 'n' => (int)$s['n'], 'brand' => $s['brand'], 'status' => $s['status'], 'pages' => (int)$s['pages'],
        'preset' => gen_style_label($plan), 'choice' => $labels, 'warnings' => $notes, 'blocks' => array_keys($blocks), 'brand_name' => $ops[$s['brand'] ?? '']['name'] ?? null, 'error' => $s['error'],
        'mobile' => $s['mobile'] ? json_decode($s['mobile'], true) : null, 'url' => "/generated/{$s['id']}/index.html", 'v' => $v = substr(md5($s['status'] . '|' . ($s['checks'] ?? '') . '|' . $s['plan']), 0, 10),
        'thumb' => !empty($s['shot']) && $s['status'] === 'built' ? "/generated/{$s['id']}/_thumb.png?v=$v-" . GEN_THUMB_REV : null, // no file checks on the mounted folder: slow for hundreds of sites
        'brief' => $s['status'] === 'built' ? "/generator/api/sites/{$s['id']}/brief" : null, 'domain' => $s['domain'] ?? null, 'checks' => $s['checks'] ? json_decode($s['checks'], true) : null, 'edited' => !empty($plan['edits']),
        'seo' => !empty($s['seo']) ? json_decode($s['seo'], true) : null, 'content' => !empty($s['content']) ? json_decode($s['content'], true) : null, 'ai' => !empty($plan['ai']),
        'tr' => !empty($s['tr']) ? json_decode($s['tr'], true) : null, 'langs' => array_keys(array_filter($plan['tr'] ?? []))];
}

$path = trim(preg_replace('#^/generator/api#', '', parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), '/');
$method = $_SERVER['REQUEST_METHOD'];
if ($path === 'health') { // before the database: it also answers when the database is what fails
    gen_json(gen_health());
    return;
}
$db = gen_db();
try {
    $seg = explode('/', $path);
    if ($path === 'catalog') {
        $markets = [];
        foreach (glob("$GEN_ROOT/markets/*.json") as $f) {
            $m = sx_json($f);
            $markets[] = ['id' => $m['id'], 'name' => is_array($m['name'] ?? null) ? ($m['name']['en'] ?? reset($m['name'])) : ($m['name'] ?? $m['id']), 'locales' => $m['locales'], 'default_locale' => $m['default_locale'], 'tag_warn' => sx_lang_tag_warnings($m)];
        }
        $presets = [];
        foreach (glob("$GEN_ROOT/tokens/presets/*.json") as $f) {
            $p = sx_json($f);
            $presets[$p['id']] = ['name' => $p['name'], 'accent' => $p['color']['accent'], 'accent2' => $p['color']['accent2'], 'bg' => $p['color']['bg']];
        }
        gen_json(['types' => gen_catalog_full(), 'markets' => $markets, 'presets' => $presets, 'languages' => array_map(fn($l) => $l['name'], sx_languages())]);
        gen_warm_availability(); // the job form opens next: every market's checks are ready by the time it is switched
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'download' && $method === 'GET') { // one site as a zip, ready for its host
        gen_send_site_zip($db, $seg[1]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'download' && $method === 'GET') { // a job's sites as one zip (?sites=a,b; all built ones by default)
        gen_send_job_zip($db, (int)$seg[1], array_values(array_filter(explode(',', (string)($_GET['sites'] ?? '')))));
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'text' && in_array($method, ['GET', 'PUT'], true)) { // each page's main text (block main-text), per language
        $q = $db->prepare("SELECT s.id, s.job_id, s.status, s.main_text, j.name, j.status AS jstatus, j.spec FROM sites s JOIN jobs j ON j.id = s.job_id WHERE s.id = ?");
        $q->execute([$seg[1]]);
        $row = $q->fetch() ?: throw new RuntimeException('No such site.');
        $text = gen_mt_parse($row['main_text']);
        $langs = array_keys(gen_job_langs(json_decode((string)$row['spec'], true) ?: [])); // the main one first; none on one-language jobs
        if ($method === 'GET') {
            $out = [];
            foreach ($text as $l => $pages) {
                $out[$l === '' ? ($langs[0] ?? '') : $l] = (object)$pages;
            }
            gen_json(['site' => $row['id'], 'job' => ['id' => (int)$row['job_id'], 'name' => $row['name']], 'langs' => $langs, 'pages' => gen_site_page_list($row['id']), 'text' => (object)$out]);
            return;
        }
        if ($row['status'] !== 'built' || in_array($row['jstatus'], ['planned', 'queued', 'running', 'checking'], true)) {
            gen_json(['error' => 'The job is still building. Edit the text when it is done.'], 409);
            return;
        }
        $b = gen_body();
        $page = (string)($b['page'] ?? '');
        $html = (string)($b['html'] ?? '');
        $lang = (string)($b['lang'] ?? '');
        if ($lang !== '' && !in_array($lang, $langs, true)) {
            gen_json(['error' => 'This site has no such language.'], 400);
            return;
        }
        $key = $lang === '' || $lang === ($langs[0] ?? '') ? '' : $lang; // the main language's texts are stored at the top
        if (!in_array($page, array_column(gen_site_page_list($row['id']), 'id'), true)) {
            gen_json(['error' => 'No such page on this site.'], 400);
            return;
        }
        if (strlen($html) > 300000) {
            gen_json(['error' => 'The text is too long (300 KB at most).'], 400);
            return;
        }
        $problems = trim($html) === '' ? [] : gen_mt_fetch_images($html); // its pictures, downloaded to be kept with the site
        if (trim($html) === '') {
            unset($text[$key][$page]);
        } else {
            $text[$key][$page] = $html;
        }
        gen_db_write($db->prepare('UPDATE sites SET main_text = ? WHERE id = ?'), [gen_mt_store($text), $row['id']]);
        gen_refresh_job((int)$row['job_id'], [$row['id']]); // pages written again, design kept
        gen_json(['ok' => true, 'images' => $problems]);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'texts' && in_array($method, ['GET', 'PUT'], true)) { // every text of the site, edited by hand (generator/texts.php)
        $q = $db->prepare('SELECT s.*, j.name AS jname, j.status AS jstatus, j.market AS jmarket, j.spec AS jspec FROM sites s JOIN jobs j ON j.id = s.job_id WHERE s.id = ?');
        $q->execute([$seg[1]]);
        $row = $q->fetch(PDO::FETCH_ASSOC) ?: throw new RuntimeException('No such site.');
        if ($row['status'] !== 'built') {
            gen_json(['error' => 'The site is not built yet.'], 409);
            return;
        }
        $spec = json_decode((string)$row['jspec'], true) ?: [];
        $site = array_diff_key($row, array_flip(['jname', 'jstatus', 'jmarket', 'jspec']));
        $cfg = gen_site_full_config($site + ['_no_text_edits' => true], $row['jmarket'], $spec['brand_ids'] ?? []); // the generator's text, without the user's
        if ($method === 'GET') {
            gen_json(['site' => $row['id'], 'job' => ['id' => (int)$row['job_id'], 'name' => $row['jname']], 'langs' => array_keys(gen_job_langs($spec)),
                'fields' => gen_txt_fields($site, $cfg, gen_txt_edits($row['text_edits']))]);
            return;
        }
        if (in_array($row['jstatus'], ['planned', 'queued', 'running', 'checking'], true)) {
            gen_json(['error' => 'The job is still building. Edit the texts when it is done.'], 409);
            return;
        }
        [$edits, $err] = gen_txt_save($site, $cfg, (array)(gen_body()['fields'] ?? []));
        if ($err) {
            gen_json(['error' => $err], 400);
            return;
        }
        gen_db_write($db->prepare('UPDATE sites SET text_edits = ? WHERE id = ?'), [$edits ? json_encode($edits, JSON_UNESCAPED_UNICODE) : null, $row['id']]);
        gen_refresh_job((int)$row['job_id'], [$row['id']]); // pages written again, design kept
        gen_json(['ok' => true, 'edited' => count($edits)]);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'assist' && $method === 'POST') { // the AI assistant on the preview: suggested wording, applied in the pencil panel (generator/assist.php)
        require_once __DIR__ . '/assist.php';
        $q = $db->prepare('SELECT s.*, j.name AS jname, j.status AS jstatus, j.market AS jmarket, j.spec AS jspec, j.project_id AS jproject FROM sites s JOIN jobs j ON j.id = s.job_id WHERE s.id = ?');
        $q->execute([$seg[1]]);
        $row = $q->fetch(PDO::FETCH_ASSOC) ?: throw new RuntimeException('No such site.');
        $q->closeCursor();
        if ($row['status'] !== 'built') {
            gen_json(['error' => 'The site is not built yet.'], 409);
            return;
        }
        try {
            gen_json(gen_assist($db, $row, gen_body()));
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 400);
        } catch (RuntimeException $e) {
            gen_json(['error' => $e->getMessage()], 502);
        }
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'domain' && $method === 'PUT') { // the site's own address (downloads write it into canonical links and schema)
        $b = gen_body();
        $d = gen_domain_clean($b['domain'] ?? '');
        if ($d === null) {
            gen_json(['error' => 'Not a domain: write it like example.com.'], 400);
            return;
        }
        gen_db_write($db->prepare('UPDATE sites SET domain = ? WHERE id = ?'), [$d === '' ? null : $d, $seg[1]]);
        gen_json(['ok' => true, 'domain' => $d === '' ? null : $d]);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'brief' && $method === 'GET') { // one site's AI brief, as a download
        gen_send_site_brief($db, $seg[1]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'briefs' && $method === 'GET') { // a job's AI briefs as a zip (?types=a,b)
        gen_send_job_briefs($db, (int)$seg[1], array_values(array_filter(explode(',', (string)($_GET['types'] ?? '')))));
    } elseif ($seg[0] === 'types') { // site types: list, copy, edit, hide, delete, history (generator/types.php)
        gen_types_api($db, $seg, $method);
    } elseif ($seg[0] === 'languages') { // languages: list, add, translate, edit, delete (generator/languages.php)
        require_once __DIR__ . '/languages.php';
        gen_languages_api($db, $seg, $method);
    } elseif ($seg[0] === 'markets') { // markets: list, add, edit, delete, history (generator/markets.php)
        gen_markets_api($db, $seg, $method);
    } elseif ($path === 'vertex' && $method === 'GET') { // Vertex AI connection (secrets are never sent back)
        gen_json(gen_vertex_public());
    } elseif ($path === 'vertex' && $method === 'PUT') {
        try {
            gen_json(gen_vertex_save(gen_body()));
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($path === 'vertex/limits' && $method === 'PUT') { // request limits for the text step (as in ACM)
        gen_json(['limits' => gen_vertex_limits_save(gen_body())]);
    } elseif ($path === 'vertex/prices' && $method === 'PUT') { // USD per 1M tokens per model; calls without a price get one
        gen_json(['prices' => (object)gen_vertex_prices_save((array)(gen_body()['prices'] ?? [])), 'usage' => gen_usage_summary()]);
    } elseif ($path === 'vertex/test' && $method === 'POST') {
        try {
            gen_json(gen_vertex_test());
        } catch (RuntimeException $e) {
            gen_json(['ok' => false, 'error' => $e->getMessage()]);
        }
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'brands' && !isset($seg[3]) && $method === 'GET') { // the job's brand facts
        gen_json(['brands' => gen_bfacts_job($db, (int)$seg[1])]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'brands' && isset($seg[3]) && ($seg[4] ?? '') === 'fill' && $method === 'POST') { // facts read from the project by Vertex AI (suggestions, not saved)
        try {
            gen_json(['facts' => (object)gen_bfacts_fill($db, (int)$seg[1], $seg[3])]);
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'brands' && isset($seg[3]) && !isset($seg[4]) && $method === 'PUT') { // confirm facts, then rebuild the built sites
        try {
            gen_bfacts_save($db, (int)$seg[1], $seg[3], (array)(gen_body()['facts'] ?? []));
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
            return;
        }
        // only the sites that show this brand: its own sites and the multi-brand ones (rankings, reviews) that list it
        $q = $db->prepare('SELECT id FROM sites WHERE job_id = ? AND (brand = ? OR brand IS NULL OR brand = \'\')');
        $q->execute([(int)$seg[1], $seg[3]]);
        gen_json(['ok' => true, 'refresh' => gen_refresh_job((int)$seg[1], array_column($q->fetchAll(), 'id'))]);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'seo' && $method === 'PUT') { // the SEO's verdict on a template: approved, changes (with a note) or none
        gen_content_columns($db);
        $b = gen_body();
        $st = in_array($b['status'] ?? null, ['approved', 'changes'], true) ? $b['status'] : null;
        $seo = $st || trim((string)($b['note'] ?? '')) !== '' ? ['status' => $st, 'note' => mb_substr(trim((string)($b['note'] ?? '')), 0, 2000), 'at' => gen_now()] : null;
        $db->prepare('UPDATE sites SET seo = ? WHERE id = ?')->execute([$seo ? json_encode($seo, JSON_UNESCAPED_UNICODE) : null, $seg[1]]);
        gen_json(['ok' => true, 'seo' => $seo]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'seo' && $method === 'POST') { // approve every built site of the job (or withdraw: status none)
        gen_content_columns($db);
        $b = gen_body();
        $seo = ($b['status'] ?? '') === 'approved' ? json_encode(['status' => 'approved', 'note' => '', 'at' => gen_now()]) : null;
        $q = $db->prepare("UPDATE sites SET seo = ? WHERE job_id = ? AND status = 'built'" . ($seo ? " AND (seo IS NULL OR json_extract(seo, '$.status') IS NOT 'changes')" : ''));
        $q->execute([$seo, (int)$seg[1]]);
        gen_json(['ok' => true, 'sites' => $q->rowCount()]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'content' && $method === 'POST') { // write the text of the approved sites (all of them, or the ids given)
        gen_content_columns($db);
        if (!gen_vertex_ready(gen_vertex_settings())) {
            gen_json(['error' => 'Vertex AI is not connected. Add an API key or a service account in Settings → Vertex AI.'], 422);
            return;
        }
        $b = gen_body();
        $ids = array_values(array_filter((array)($b['sites'] ?? []), 'is_string'));
        $again = $ids || !empty($b['again']); // sites named one by one, or «rewrite» ticked: written again too; else only sites without AI text
        $q = $db->prepare("SELECT id FROM sites WHERE job_id = ? AND status = 'built' AND json_extract(seo, '$.status') = 'approved'
            AND (content IS NULL OR json_extract(content, '$.state') NOT IN ('queued', 'writing'))" . ($again ? '' : " AND json_extract(plan, '$.ai') IS NULL"));
        $q->execute([(int)$seg[1]]);
        $todo = array_values(array_filter(array_column($q->fetchAll(), 'id'), fn($id) => !$ids || in_array($id, $ids, true)));
        if (!$todo) {
            gen_json(['error' => $again ? 'No approved, built site is waiting for text. Approve sites first.' : 'Every approved site already has AI text. Tick «Also rewrite the sites that have AI text» to write it again.'], 422);
            return;
        }
        $set = $db->prepare('UPDATE sites SET content = ? WHERE id = ?');
        foreach ($todo as $id) {
            $set->execute([json_encode(['state' => 'queued', 'at' => gen_now()]), $id]);
        }
        gen_content_spawn((int)$seg[1]);
        gen_json(['ok' => true, 'sites' => count($todo)]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'translate' && $method === 'POST') { // translate the approved sites with AI text into the job's other languages
        gen_tr_columns($db);
        if (!gen_vertex_ready(gen_vertex_settings())) {
            gen_json(['error' => 'Vertex AI is not connected. Add an API key or a service account in Settings → Vertex AI.'], 422);
            return;
        }
        $jq = $db->prepare('SELECT spec FROM jobs WHERE id = ?');
        $jq->execute([(int)$seg[1]]);
        if (!gen_job_langs(json_decode((string)$jq->fetchColumn(), true) ?: [])) {
            gen_json(['error' => 'This job has one language. Turn on multi-language sites in the job first.'], 422);
            return;
        }
        $b = gen_body();
        $ids = array_values(array_filter((array)($b['sites'] ?? []), 'is_string'));
        $again = !empty($b['again']); // «translate again» ticked: translated sites are translated anew, from scratch
        $q = $db->prepare("SELECT id, plan FROM sites WHERE job_id = ? AND status = 'built' AND json_extract(seo, '$.status') = 'approved' AND json_extract(plan, '$.ai') IS NOT NULL
            AND (content IS NULL OR json_extract(content, '$.state') NOT IN ('queued', 'writing')) AND (tr IS NULL OR json_extract(tr, '$.state') NOT IN ('queued', 'writing'))");
        $q->execute([(int)$seg[1]]);
        $todo = [];
        foreach ($q->fetchAll() as $r) { // the button: sites not translated yet (and all with «again»); a site's own button: that site, its new or changed text
            if ($ids ? in_array($r['id'], $ids, true) : ($again || !array_filter((json_decode($r['plan'], true) ?: [])['tr'] ?? []))) {
                $todo[] = $r['id'];
            }
        }
        if (!$todo) {
            gen_json(['error' => $ids || $again ? 'No approved, built site with AI text is waiting for translation. Write the text first.' : 'Every approved site with AI text is already translated. Tick «Also translate the translated sites again» to translate them anew.'], 422);
            return;
        }
        $set = $db->prepare('UPDATE sites SET tr = ? WHERE id = ?');
        foreach ($todo as $id) {
            $set->execute([json_encode(['state' => 'queued', 'at' => gen_now()] + ($again && !$ids ? ['fresh' => true] : [])), $id]);
        }
        gen_tr_spawn((int)$seg[1]);
        gen_json(['ok' => true, 'sites' => count($todo)]);
    } elseif ($path === 'sports' && $method === 'GET') { // the sports library (lib/sports.php) as a market's site would show it
        require_once __DIR__ . '/sports.php';
        $markets = [];
        foreach (glob("$GEN_ROOT/markets/*.json") as $f) {
            $markets[basename($f, '.json')] = json_decode((string)file_get_contents($f), true) ?: [];
        }
        $m = isset($markets[$_GET['market'] ?? '']) ? (string)$_GET['market'] : (string)(array_keys($markets)[0] ?? '');
        $all = sx_languages();
        $loc = $markets[$m]['locales'] ?? ['en'];
        $l = isset($all[$_GET['lang'] ?? '']) ? (string)$_GET['lang'] : (string)($markets[$m]['locales'][0] ?? 'en');
        $sports = [];
        foreach (sx_sports($m) as $id => $s) {
            $sports[] = ['id' => $id, 'name' => sx_sport_name($id, $l, $m), 'outcomes' => $s['outcomes'], 'leagues' => sx_sport_leagues($id, $l, $m), 'edit' => gen_sport_leagues_edit($id, $m, $loc), 'bets' => array_values(sx_sport_bets($id, $l)),
                'pictures' => array_map(fn($n, $p) => ['name' => $n, 'v' => filemtime((string)sx_sport_picture_file($n))] + $p, array_keys($pics = sx_sport_pictures($id)), $pics),
                'icons' => ['outline' => sx_sport_glyph($id, 'outline'), 'rounded' => sx_sport_glyph($id, 'rounded'), 'filled' => sx_sport_glyph($id, 'filled')]];
        }
        gen_json(['market' => $m, 'lang' => $l, 'locales' => array_map(fn($k) => [(string)$k, sx_lang_native((string)$k)], $loc), 'sports' => $sports, 'markets' => array_map(fn($k) => [(string)$k, $markets[$k]['name'] ?? $k], array_keys($markets)),
            'langs' => array_map(fn($k) => [(string)$k, sx_lang_native((string)$k)], array_keys($all))]);
    } elseif ($path === 'sports/form') { // the sport settings form: the sports in a market's order; POST: also example draws of the settings
        require_once __DIR__ . '/sports.php';
        $in = $method === 'POST' ? gen_body() : $_GET;
        $m = is_string($in['market'] ?? null) && preg_match('/^[a-z]{2,8}$/', $in['market']) ? $in['market'] : '';
        $set = gen_sports_clean($in['sports'] ?? null) ?? GEN_SPORTS_DEFAULT;
        gen_json(['sports' => gen_sports_form($m, ($in['lang'] ?? '') === 'en' ? 'en' : 'ru'), 'default' => GEN_SPORTS_DEFAULT, 'examples' => array_map(fn($k) => gen_sports_draw($set, $m, "example-$k"), [1, 2, 3])]);
    } elseif ($path === 'sports/leagues' && $method === 'POST') { // a market's leagues of a sport; leagues null: the library's again
        require_once __DIR__ . '/sports.php';
        $in = gen_body();
        try {
            gen_sport_leagues_save((string)($in['market'] ?? ''), (string)($in['sport'] ?? ''), is_array($in['leagues'] ?? null) ? $in['leagues'] : null);
            gen_json(['ok' => true]);
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'sports' && ($seg[1] ?? '') === 'img' && isset($seg[2]) && $method === 'GET') { // a sport's picture; ?s=1: half size
        $f = sx_sport_picture_file(preg_replace('/\.webp$/', '', $seg[2]), !empty($_GET['s']));
        if (!$f) {
            gen_json(['error' => 'No such picture.'], 404);
            return;
        }
        header('Content-Type: image/webp');
        header('Cache-Control: public, max-age=604800');
        readfile($f);
    } elseif ($path === 'slots' && $method === 'GET') { // the slot library (generator/slots.php)
        require_once __DIR__ . '/slots.php';
        $lib = json_decode((string)@file_get_contents(gen_slots_dir() . '/library.json'), true) ?: [];
        gen_json(['games' => gen_slots_library(), 'pool' => GEN_SLOTS_DEFAULT['to'], 'source' => $lib['source'] ?? '', 'collected' => $lib['collected'] ?? '']);
    } elseif ($seg[0] === 'slots' && ($seg[1] ?? '') === 'img' && isset($seg[2]) && $method === 'GET') { // a slot thumbnail
        require_once __DIR__ . '/slots.php';
        $f = gen_slot_file($seg[2]);
        if (!$f) {
            gen_json(['error' => 'No such slot image.'], 404);
            return;
        }
        header('Content-Type: image/webp');
        header('Cache-Control: public, max-age=604800');
        readfile($f);
    } elseif ($path === 'logos' && $method === 'POST') { // a brand logo from the project form, prepared by the browser
        require_once __DIR__ . '/logos.php';
        try {
            gen_json(gen_logo_save((string)(gen_body()['image'] ?? '')));
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'logos' && isset($seg[1]) && $method === 'GET') { // a stored logo (the project form's preview)
        require_once __DIR__ . '/logos.php';
        $f = gen_logo_file($seg[1]);
        if (!$f) {
            gen_json(['error' => 'No such logo.'], 404);
            return;
        }
        header('Content-Type: ' . (str_ends_with($f, '.webp') ? 'image/webp' : 'image/png'));
        header('Cache-Control: private, max-age=86400');
        readfile($f);
    } elseif ($path === 'shots' && $method === 'POST') { // an app screenshot from the job form, prepared by the browser
        try {
            gen_json(['id' => gen_shot_save(gen_body())]);
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'shots' && isset($seg[1]) && $method === 'GET') { // a stored screenshot (the job form's previews)
        $f = gen_shot_file($seg[1], isset($_GET['s']));
        if (!$f || !is_file($f)) {
            gen_json(['error' => 'No such screenshot.'], 404);
            return;
        }
        header('Content-Type: ' . (str_ends_with($f, '.webp') ? 'image/webp' : 'image/jpeg'));
        header('Cache-Control: private, max-age=86400');
        readfile($f);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'rebuild' && $method === 'POST') { // one site again: same plan, current engine and data
        $q = $db->prepare('SELECT s.job_id, j.status FROM sites s JOIN jobs j ON j.id = s.job_id WHERE s.id = ?');
        $q->execute([$seg[1]]);
        $row = $q->fetch() ?: throw new RuntimeException('No such site.');
        if (in_array($row['status'], ['planned', 'queued', 'running', 'checking'], true)) {
            gen_json(['error' => 'The job is building. Rebuild the site when it has finished.'], 409);
            return;
        }
        $db->prepare("UPDATE sites SET status = 'planned', error = NULL, mobile = NULL WHERE id = ?")->execute([$seg[1]]);
        $db->prepare("UPDATE jobs SET status = 'planned' WHERE id = ?")->execute([(int)$row['job_id']]); // the job page polls until it is built
        gen_spawn((int)$row['job_id']);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'ai' && $method === 'DELETE') { // back to the template's text
        $q = $db->prepare('SELECT job_id, plan FROM sites WHERE id = ?');
        $q->execute([$seg[1]]);
        $row = $q->fetch() ?: throw new RuntimeException('No such site.');
        $plan = json_decode($row['plan'], true) ?: [];
        unset($plan['ai']);
        gen_content_columns($db);
        $db->prepare('UPDATE sites SET plan = ?, content = NULL WHERE id = ?')->execute([json_encode($plan, JSON_UNESCAPED_UNICODE), $seg[1]]);
        gen_refresh_job((int)$row['job_id'], [$seg[1]]);
        gen_json(['ok' => true]);
    } elseif ($path === 'prompts' && $method === 'GET') { // the prompts that write texts (generator/prompts.php), for Settings → Prompts
        $edited = gen_prompt_overrides();
        $out = [];
        foreach (GEN_PROMPTS as $id => $p) {
            $out[] = ['id' => $id, 'group' => $p['group'], 'title' => $p['title'], 'about' => $p['about'], 'vars' => (object)$p['vars'], 'required' => $p['required'] ?? [],
                'answer' => $p['answer'], 'tail_about' => $p['tail_about'] ?? '', 'default' => $p['default'], 'text' => $edited[$id] ?? $p['default'], 'edited' => isset($edited[$id])];
        }
        gen_json(['prompts' => $out]);
    } elseif ($seg[0] === 'prompts' && isset($seg[1]) && in_array($method, ['PUT', 'DELETE'], true)) {
        if (!isset(GEN_PROMPTS[$seg[1]])) {
            gen_json(['error' => 'No such prompt.'], 404);
            return;
        }
        $text = $method === 'DELETE' ? null : (string)(gen_body()['text'] ?? '');
        if ($text !== null && ($err = gen_prompt_check($seg[1], $text))) {
            gen_json(['error' => $err], 400);
            return;
        }
        gen_prompt_save($seg[1], $text);
        gen_json(['ok' => true]);
    } elseif ($path === 'settings' && $method === 'GET') {
        gen_json(['settings' => gen_settings(), 'defaults' => GEN_SETTINGS]);
    } elseif ($path === 'settings' && $method === 'PUT') {
        gen_json(['settings' => gen_save_settings(gen_body())]);
    } elseif ($path === 'availability') {
        gen_json(gen_availability(preg_replace('/[^a-z]/', '', $_GET['market'] ?? 'xx')));
    } elseif ($path === 'projects' && $method === 'GET') {
        gen_usage_table($db);
        gen_json($db->query('SELECT p.*, (SELECT COUNT(*) FROM jobs j WHERE j.project_id = p.id) AS jobs,
            (SELECT COUNT(*) FROM sites s JOIN jobs j ON j.id = s.job_id WHERE j.project_id = p.id) AS sites,
            (SELECT COALESCE(SUM(cost_usd), 0) FROM ai_usage u WHERE u.project_id = p.id) AS ai_cost,
            (SELECT COUNT(*) FROM ai_usage u WHERE u.project_id = p.id) AS ai_calls FROM projects p ORDER BY p.id DESC')->fetchAll());
    } elseif ($path === 'projects' && $method === 'POST') {
        $name = trim(gen_body()['name'] ?? '');
        if ($name === '') {
            gen_json(['error' => 'Give the project a name.'], 422);
            return;
        }
        $db->prepare('INSERT INTO projects (name, created, info) VALUES (?, ?, ?)')->execute([mb_substr($name, 0, 120), gen_now(),
            json_encode(gen_project_info(['product' => (string)(gen_body()['product'] ?? 'both'), 'brand_facts' => gen_pfacts_default()]), JSON_UNESCAPED_UNICODE)]);
        gen_json(['id' => (int)$db->lastInsertId()]);
    } elseif ($seg[0] === 'projects' && ($seg[2] ?? '') === 'files' && !isset($seg[3]) && $method === 'POST') { // upload a document as project information
        $b = gen_body();
        $p = $db->prepare('SELECT id FROM projects WHERE id = ?');
        $p->execute([(int)$seg[1]]);
        $p->fetchColumn() ?: throw new RuntimeException('No such project.');
        $data = base64_decode((string)($b['data'] ?? ''), true);
        if ($data === false) {
            gen_json(['error' => 'The file did not arrive. Try again.'], 422);
            return;
        }
        try {
            gen_json(gen_pfile_add($db, (int)$seg[1], (string)($b['name'] ?? ''), $data));
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'projects' && ($seg[2] ?? '') === 'files' && isset($seg[3]) && $method === 'GET') { // the text kept from a document
        gen_pfiles_table($db);
        $q = $db->prepare('SELECT name, text FROM project_files WHERE id = ? AND project_id = ?');
        $q->execute([(int)$seg[3], (int)$seg[1]]);
        $f = $q->fetch() ?: throw new RuntimeException('No such file.');
        header('Content-Type: text/plain; charset=utf-8');
        echo $f['text'];
    } elseif ($seg[0] === 'projects' && ($seg[2] ?? '') === 'files' && isset($seg[3]) && $method === 'DELETE') {
        gen_pfiles_table($db);
        $db->prepare('DELETE FROM project_files WHERE id = ? AND project_id = ?')->execute([(int)$seg[3], (int)$seg[1]]);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'projects' && isset($seg[1]) && $method === 'GET') {
        $p = $db->prepare('SELECT * FROM projects WHERE id = ?');
        $p->execute([(int)$seg[1]]);
        $project = $p->fetchAll()[0] ?? throw new RuntimeException('No such project.');
        $project['info'] = gen_project_info(json_decode($project['info'] ?? '{}', true) ?: []);
        $j = $db->prepare('SELECT j.id, j.name, j.market, j.status, j.compare, j.created, j.outdated, (SELECT COUNT(*) FROM sites s WHERE s.job_id = j.id) AS sites,
            (SELECT COUNT(*) FROM sites s WHERE s.job_id = j.id AND s.status = \'built\') AS built FROM jobs j WHERE j.project_id = ? ORDER BY j.id DESC');
        $j->execute([$project['id']]);
        gen_json(['project' => $project, 'jobs' => $j->fetchAll(), 'files' => gen_pfiles_list($db, (int)$project['id']), 'usage' => gen_usage_summary('project_id = ' . (int)$project['id'])]);
    } elseif ($seg[0] === 'projects' && isset($seg[1]) && $method === 'PUT') { // rename the project, edit its information for the AI briefs
        $b = gen_body();
        $name = trim((string)($b['name'] ?? ''));
        if ($name === '') {
            gen_json(['error' => 'Give the project a name.'], 422);
            return;
        }
        $old = $db->prepare('SELECT info FROM projects WHERE id = ?');
        $old->execute([(int)$seg[1]]);
        $old = gen_project_info(json_decode((string)$old->fetchColumn(), true) ?: []);
        $info = gen_project_info($b['info'] ?? []);
        if ($errs = array_merge(gen_pfacts_errors($info['brand_facts']), gen_poffers_errors($info['offers']))) {
            gen_json(['error' => implode(' ', $errs)], 422);
            return;
        }
        // the writes wait out a build or an AI run writing at the same moment, instead of failing
        $q = gen_db_write($db->prepare('UPDATE projects SET name = ?, info = ? WHERE id = ?'), [mb_substr($name, 0, 120), json_encode($info, JSON_UNESCAPED_UNICODE), (int)$seg[1]]);
        if (!$q->rowCount()) {
            throw new RuntimeException('No such project.');
        }
        $outdated = 0;
        $licKeys = ['licence_regulator', 'licence_no', 'licence_short', 'brand_facts', 'offers', 'logo']; // what the sites show: licence, brand facts, offers, logo
        if (array_intersect_key($old, array_flip($licKeys)) !== array_intersect_key($info, array_flip($licKeys))) {
            // the licence is on the pages: the jobs with built sites are marked, and the user picks which to rebuild
            $o = gen_db_write($db->prepare("UPDATE jobs SET outdated = 1 WHERE project_id = ? AND EXISTS (SELECT 1 FROM sites s WHERE s.job_id = jobs.id AND s.status IN ('built', 'failed'))"), [(int)$seg[1]]);
            $outdated = $o->rowCount();
        }
        gen_json(['ok' => true, 'outdated' => $outdated]);
    } elseif ($seg[0] === 'projects' && ($seg[2] ?? '') === 'facts' && ($seg[3] ?? '') === 'fill' && $method === 'POST') { // brand facts read from the project by Vertex AI (suggestions, not saved)
        try {
            gen_json(['facts' => (object)gen_pfacts_fill($db, (int)$seg[1], (array)(gen_body()['fields'] ?? []))]);
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'projects' && ($seg[2] ?? '') === 'colors' && $method === 'POST') { // brand colours read from a screenshot by Vertex AI (suggestions, not saved)
        require_once __DIR__ . '/colors.php';
        try {
            $b = gen_body();
            gen_json(gen_colors_detect((int)$seg[1], (string)($b['image'] ?? ''), ($b['lang'] ?? '') === 'en' ? 'en' : 'ru')); // colours, model, tokens, cost
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'projects' && ($seg[2] ?? '') === 'offers' && ($seg[3] ?? '') === 'fill' && $method === 'POST') { // offers read from the project by Vertex AI (suggestions, not saved)
        try {
            gen_json(['offers' => gen_poffers_fill($db, (int)$seg[1])]);
        } catch (InvalidArgumentException $e) {
            gen_json(['error' => $e->getMessage()], 422);
        }
    } elseif ($seg[0] === 'projects' && ($seg[2] ?? '') === 'outdated' && $method === 'POST') { // rebuild the chosen out-of-date jobs, and leave the others as they are
        $b = gen_body();
        $rebuild = array_map('intval', (array)($b['rebuild'] ?? []));
        $refresh = array_map('intval', (array)($b['refresh'] ?? []));
        $q = $db->prepare('SELECT id FROM jobs WHERE project_id = ? AND outdated = 1');
        $q->execute([(int)$seg[1]]);
        foreach (array_column($q->fetchAll(), 'id') as $jid) {
            if (in_array((int)$jid, $refresh, true)) {
                gen_refresh_job((int)$jid);
            } elseif (in_array((int)$jid, $rebuild, true)) {
                gen_rebuild_job((int)$jid);
            } elseif (!empty($b['dismiss'])) {
                $db->prepare('UPDATE jobs SET outdated = 0 WHERE id = ?')->execute([(int)$jid]);
            }
        }
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'projects' && isset($seg[1]) && $method === 'DELETE') {
        foreach ($db->query('SELECT s.id FROM sites s JOIN jobs j ON j.id = s.job_id WHERE j.project_id = ' . (int)$seg[1])->fetchAll() as $r) {
            gen_remove_files($r['id']);
        }
        $db->prepare('DELETE FROM projects WHERE id = ?')->execute([(int)$seg[1]]);
        gen_purge_deleted_jobs(); // its jobs' brands, articles and logs
        gen_json(['ok' => true]);
    } elseif ($path === 'jobs' && $method === 'POST') {
        $b = gen_project_product_fit(gen_body(), (int)(gen_body()['project_id'] ?? 0));
        [$name, $spec, $err] = gen_job_input($b);
        if ($err || empty($b['project_id'])) {
            gen_json(['error' => $err ?: 'No project.'], 422);
            return;
        }
        $spec['links'] = 'keitaro'; // referral links as #keitaro (jobs made before keep the brand's own address)
        $db->prepare('INSERT INTO jobs (project_id, name, market, spec, status, created) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([(int)$b['project_id'], $name, $spec['market'], json_encode($spec, JSON_UNESCAPED_UNICODE), 'planned', gen_now()]);
        $jobId = (int)$db->lastInsertId();
        $n = gen_replan_job($jobId, $spec);
        gen_json(['id' => $jobId, 'sites' => $n]);
    } elseif ($seg[0] === 'jobs' && isset($seg[1]) && !isset($seg[2]) && $method === 'PUT') { // edit the job, then rebuild it
        $jobId = (int)$seg[1];
        $cur = $db->prepare('SELECT status FROM jobs WHERE id = ?');
        $cur->execute([$jobId]);
        $status = $cur->fetchAll(PDO::FETCH_COLUMN)[0] ?? false;
        if ($status === false) {
            throw new RuntimeException('No such job.');
        }
        if (in_array($status, ['planned', 'queued', 'running', 'checking'], true)) {
            gen_json(['error' => 'The job is still building. Edit it when it is done.'], 409);
            return;
        }
        $pq = $db->prepare('SELECT project_id FROM jobs WHERE id = ?');
        $pq->execute([(int)$seg[1]]);
        [$name, $spec, $err] = gen_job_input(gen_project_product_fit(gen_body(), (int)$pq->fetchColumn()));
        if ($err) {
            gen_json(['error' => $err], 422);
            return;
        }
        $old = $db->prepare('SELECT spec FROM jobs WHERE id = ?');
        $old->execute([$jobId]);
        if (($old = json_decode((string)$old->fetchColumn(), true)['links'] ?? null) !== null) { // the job's referral link format stays
            $spec['links'] = $old;
        }
        $db->prepare('UPDATE jobs SET name = ?, market = ?, spec = ?, status = ? WHERE id = ?')
            ->execute([$name, $spec['market'], json_encode($spec, JSON_UNESCAPED_UNICODE), 'planned', $jobId]);
        $n = gen_replan_job($jobId, $spec);
        gen_json(['id' => $jobId, 'sites' => $n]);
    } elseif ($seg[0] === 'jobs' && isset($seg[1]) && !isset($seg[2]) && $method === 'GET') {
        $j = $db->prepare('SELECT j.*, p.name AS project_name FROM jobs j JOIN projects p ON p.id = j.project_id WHERE j.id = ?');
        $j->execute([(int)$seg[1]]);
        $job = $j->fetchAll()[0] ?? throw new RuntimeException('No such job.');
        $job['status'] = gen_heal_job((int)$job['id'], $job['status']);
        $busy = gen_busy_job();
        $job['busy'] = $busy && (int)$busy['id'] !== (int)$job['id'] ? $busy : null;
        $cat = gen_catalog_full();
        gen_content_columns($db);
        gen_tr_columns($db);
        $rows = $db->prepare('SELECT id, job_id, n, type, brand, choice, plan, status, warnings, error, pages, mobile, checks, created, seo, content, tr, domain, visual IS NOT NULL AS shot
            FROM sites WHERE job_id = ? ORDER BY type, n'); // not the code fingerprints and screenshot prints: megabytes for a big job
        $rows->execute([$job['id']]);
        $job['spec'] = json_decode($job['spec'], true);
        unset($job['log']);
        $job['facts_left'] = gen_bfacts_unconfirmed($db, (int)$job['id']); // brand facts still example data: {brand name: [labels]}
        $job['usage'] = gen_usage_summary('job_id = ' . (int)$job['id']); // Vertex AI calls and their cost
        gen_content_heal($db, (int)$job['id']); // a text run that died: start it again
        gen_tr_heal($db, (int)$job['id']); // a translation run that died too
        gen_json(['job' => $job, 'tag_warn' => gen_job_tag_warnings($job), 'types' => array_map(fn($t) => $t['label'], $cat), 'sites' => array_map(fn($s) => gen_site_row($s, $cat), $rows->fetchAll())]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'diff') {
        // worked out in the background (seconds to a minute on a big network); the page asks again until it is ready
        $r = gen_job_diff((int)$seg[1], false);
        if ($r === null) {
            gen_spawn_diff((int)$seg[1]);
            $r = ['pending' => true];
        }
        gen_json($r);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'retry' && $method === 'POST') {
        $db->prepare("UPDATE sites SET status = 'planned', error = NULL WHERE job_id = ? AND status = 'failed'")->execute([(int)$seg[1]]);
        $db->prepare("UPDATE jobs SET status = 'planned' WHERE id = ?")->execute([(int)$seg[1]]); // the page polls from now on
        gen_spawn((int)$seg[1]);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'editor' && isset($seg[3]) && in_array($method, ['GET', 'PUT'], true)) { // bulk editor of a type in a job
        $jobId = (int)$seg[1];
        $type = preg_replace('/[^a-z-]/', '', $seg[3]);
        $q = $db->prepare('SELECT id, name, status, spec FROM jobs WHERE id = ?');
        $q->execute([$jobId]);
        $job = $q->fetchAll()[0] ?? throw new RuntimeException('No such job.');
        $spec = json_decode($job['spec'], true);
        if (!isset($spec['types'][$type])) {
            throw new RuntimeException('This job has no sites of that type.');
        }
        if ($method === 'GET') {
            $n = $db->prepare('SELECT COUNT(*) FROM sites WHERE job_id = ? AND type = ?');
            $n->execute([$jobId, $type]);
            gen_json(['job' => ['id' => $jobId, 'name' => $job['name'], 'status' => $job['status']], 'type' => $type, 'label' => gen_catalog()[$type]['label'],
                'sites' => (int)$n->fetchColumn(), 'schema' => gen_editor_schema($type), 'edits' => $spec['edits'][$type] ?? (object)[]]);
            return;
        }
        if (in_array($job['status'], ['planned', 'queued', 'running', 'checking'], true)) {
            gen_json(['error' => 'The job is still building. Edit it when it is done.'], 409);
            return;
        }
        [$edits, $err] = gen_clean_edits(gen_body(), $type);
        if ($err) {
            gen_json(['error' => $err], 422);
            return;
        }
        $spec['edits'][$type] = $edits;
        $db->prepare('UPDATE jobs SET spec = ?, status = ? WHERE id = ?')->execute([json_encode($spec, JSON_UNESCAPED_UNICODE), 'planned', $jobId]);
        $db->prepare("UPDATE sites SET status = 'planned', error = NULL, mobile = NULL WHERE job_id = ? AND type = ?")->execute([$jobId, $type]);
        gen_spawn($jobId);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'editor' && in_array($method, ['GET', 'PUT'], true)) { // one site's own edits
        $q = $db->prepare('SELECT s.id, s.type, s.plan, s.job_id, j.name, j.status, j.spec FROM sites s JOIN jobs j ON j.id = s.job_id WHERE s.id = ?');
        $q->execute([$seg[1]]);
        $row = $q->fetchAll()[0] ?? throw new RuntimeException('No such site.');
        $plan = json_decode($row['plan'], true);
        $spec = json_decode($row['spec'], true);
        if ($method === 'GET') {
            gen_json(['job' => ['id' => (int)$row['job_id'], 'name' => $row['name'], 'status' => $row['status']], 'site' => $row['id'], 'type' => $row['type'],
                'label' => gen_catalog()[$row['type']]['label'], 'schema' => gen_editor_schema($row['type']), 'edits' => $plan['edits'] ?? (object)[],
                'type_edits' => $spec['edits'][$row['type']] ?? (object)[], 'url' => "/generated/{$row['id']}/index.html",
                'current' => gen_site_current($row['id'], gen_editor_schema($row['type']))]);
            return;
        }
        if (in_array($row['status'], ['planned', 'queued', 'running', 'checking'], true)) {
            gen_json(['error' => 'The job is still building. Edit it when it is done.'], 409);
            return;
        }
        [$edits, $err] = gen_clean_edits(gen_body(), $row['type']);
        if ($err) {
            gen_json(['error' => $err], 422);
            return;
        }
        $plan['edits'] = $edits;
        $db->prepare("UPDATE sites SET plan = ?, status = 'planned', error = NULL, mobile = NULL WHERE id = ?")->execute([json_encode($plan), $row['id']]);
        $db->prepare("UPDATE jobs SET status = 'planned' WHERE id = ?")->execute([(int)$row['job_id']]);
        gen_spawn((int)$row['job_id']);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'compare' && $method === 'PUT') { // count the job in other jobs' comparisons, or not
        $db->prepare('UPDATE jobs SET compare = ? WHERE id = ?')->execute([empty(gen_body()['compare']) ? 0 : 1, (int)$seg[1]]);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'restyle' && $method === 'POST') { // new looks, same variations, then rebuild
        gen_restyle_job((int)$seg[1]);
        $db->prepare("UPDATE sites SET status = 'planned', error = NULL, mobile = NULL WHERE job_id = ?")->execute([(int)$seg[1]]);
        $db->prepare("UPDATE jobs SET status = 'planned' WHERE id = ?")->execute([(int)$seg[1]]);
        gen_spawn((int)$seg[1]);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'csv' && $method === 'GET') { // the CSV template: every page of the job's built sites
        $csv = gen_pcsv_template((int)$seg[1]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="job-' . (int)$seg[1] . '-pages.csv"');
        echo $csv;
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'csv' && $method === 'POST') { // pages' SEO title, description, H1 and main text from a CSV (generator/pagecsv.php)
        $text = (string)(gen_body()['csv'] ?? '');
        if (strlen($text) > 20000000) {
            gen_json(['error' => 'The file is too large (20 MB at most).'], 400);
            return;
        }
        $r = gen_pcsv_apply((int)$seg[1], $text);
        gen_json($r, isset($r['errors']) ? 422 : 200);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'refresh' && $method === 'POST') { // quick refresh of every built site
        gen_json(['ok' => true, 'sites' => gen_refresh_job((int)$seg[1])]);
    } elseif ($seg[0] === 'jobs' && ($seg[2] ?? '') === 'rebuild' && $method === 'POST') { // same plans, current engine
        gen_rebuild_job((int)$seg[1]);
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'jobs' && isset($seg[1]) && $method === 'DELETE') {
        $r = $db->prepare('SELECT id FROM sites WHERE job_id = ?');
        $r->execute([(int)$seg[1]]);
        foreach ($r->fetchAll() as $row) {
            gen_remove_files($row['id']);
        }
        $db->prepare('DELETE FROM jobs WHERE id = ?')->execute([(int)$seg[1]]);
        gen_purge_deleted_jobs(); // its brands, articles and logs
        gen_json(['ok' => true]);
    } elseif ($seg[0] === 'sites' && ($seg[2] ?? '') === 'mobile' && $method === 'POST') {
        $b = gen_body();
        $m = ['overflow' => (int)($b['overflow'] ?? 0), 'cta' => isset($b['cta']) ? (int)$b['cta'] : null, 'fold' => 667, 'checked' => gen_now()];
        $db->prepare('UPDATE sites SET mobile = ? WHERE id = ?')->execute([json_encode($m), $seg[1]]);
        gen_json(['ok' => true]);
    } else {
        gen_json(['error' => 'Not found'], 404);
    }
} catch (Throwable $e) {
    if (str_contains($e->getMessage(), 'database is locked')) { // still busy after the waits: say so, not SQLite's words
        gen_json(['error' => 'The database stayed busy (a build or an AI run was writing to it), so this was not saved. Try again in a minute.'], 503);
        return;
    }
    gen_json(['error' => $e->getMessage()], 400);
}

/** Name and spec from the job form. Returns [name, spec, error]. */
/** A job form's input fitted to its project's product (casino or sports only): brands offer it, product variations
 *  and site types that need the other product are dropped. A project for both leaves the input as it is. */
function gen_project_product_fit(array $b, int $projectId): array
{
    $q = gen_db()->prepare('SELECT info FROM projects WHERE id = ?');
    $q->execute([$projectId]);
    $prod = gen_project_info(json_decode((string)$q->fetchColumn(), true) ?: [])['product'];
    if ($prod === 'both') {
        return $b;
    }
    foreach ((array)($b['brands'] ?? []) as $i => $br) {
        if (is_array($br)) {
            $b['brands'][$i]['products'] = $prod;
        }
    }
    $fits = $prod === 'casino' ? ['casino'] : ['sports', 'live'];
    $cat = gen_catalog_full();
    foreach ((array)($b['types'] ?? []) as $t => $v) {
        if (!empty($cat[$t]['needs']) && $cat[$t]['needs'] !== $prod && empty($cat[$t]['axes']['product'])) { // rankings pick their product instead
            unset($b['types'][$t]);
            continue;
        }
        if (isset($v['variations']['product'])) {
            $keep = array_values(array_intersect((array)$v['variations']['product'], $fits));
            $b['types'][$t]['variations']['product'] = $keep ?: [$prod];
        }
    }
    return $b;
}

function gen_job_input(array $b): array
{
    global $GEN_ROOT;
    $types = [];
    foreach ((array)($b['types'] ?? []) as $t => $v) {
        $count = max(0, min(50, (int)($v['count'] ?? 0)));
        if ($count && isset(gen_catalog()[$t])) {
            $types[$t] = ['count' => $count, 'variations' => array_map(fn($o) => array_values(array_filter((array)$o, 'is_string')), (array)($v['variations'] ?? []))];
        }
    }
    $spec = ['market' => preg_replace('/[^a-z]/', '', $b['market'] ?? ''), 'brands' => gen_clean_brands((array)($b['brands'] ?? [])), 'types' => $types,
        'colors' => array_filter(array_map(fn($c) => preg_match('/^#[0-9a-fA-F]{6}$/', (string)$c) ? $c : null, (array)($b['colors'] ?? []))),
        'copy' => ($b['copy'] ?? 'demo') === 'placeholder' ? 'placeholder' : 'demo',
        'rows' => in_array($b['rows'] ?? '', ['swipe', 'stack', 'both'], true) ? $b['rows'] : 'both',
        'disclosure' => in_array($b['disclosure'] ?? 'off', ['top', 'footer', 'off'], true) ? $b['disclosure'] : 'off',
        'h1' => ($b['h1'] ?? 'top') === 'text' ? 'text' : 'top', // the page's H1: the top block's, or the main text's
        'sample_brands' => max(0, min(count(GEN_SAMPLE_NAMES), (int)($b['sample_brands'] ?? 7)))];
    require_once __DIR__ . '/samplereviews.php';
    [$spec['reviews'], $revErr] = gen_sreviews_input($b['reviews'] ?? null);
    [$rank, $rankErr] = gen_rank_input($b['rank'] ?? null, $spec['sample_brands']);
    if ($rank) {
        $spec['rank'] = $rank;
    }
    [$shots, $shotErr] = gen_shots_input($b['shots'] ?? null);
    if ($shots) {
        $spec['shots'] = $shots;
    }
    require_once __DIR__ . '/slots.php';
    [$slots, $slotErr] = gen_slots_input($b['slots'] ?? null); // the slots of casino game strips: how many and which
    if ($slots) {
        $spec['slots'] = $slots;
    }
    require_once __DIR__ . '/sports.php';
    if ($sports = gen_sports_clean($b['sports'] ?? null)) { // the job's own sports; without them, the project's
        $spec['sports'] = $sports;
    }
    [$langs, $langErr] = gen_job_langs_input((array)($b['langs'] ?? []));
    if ($langs) { // a multi-language job: its market is the main language's
        $spec['langs'] = $langs;
        $spec['market'] = $langs['list'][0]['market'];
    }
    $name = mb_substr(trim($b['name'] ?? ''), 0, 120);
    $err = match (true) {
        $name === '' => 'Give the job a name.',
        $langErr !== null => $langErr,
        $revErr !== null => $revErr,
        $shotErr !== null => $shotErr,
        $slotErr !== null => $slotErr,
        $rankErr !== null => $rankErr,
        !is_file("$GEN_ROOT/markets/{$spec['market']}.json") => 'Pick a market.',
        !$types => 'Tick at least one site type.',
        !$spec['brands'] => 'Add at least one brand.',
        default => null,
    };
    return [$name, $spec, $err];
}

/**
 * Write the job's brands, plan its sites and start the worker. Sites that keep their id (same type and number) keep
 * their seed and preset, so an edit changes what was edited and not every site's look. Removed sites lose their files.
 */
function gen_replan_job(int $jobId, array $spec): int
{
    $db = gen_db();
    $spec['brand_ids'] = gen_materialise_brands($spec['brands'], $spec['market'], $jobId, $spec['copy'] ?? 'demo', $spec['colors']['primary'] ?? '');
    $rivals = gen_user_brands($spec) ? gen_job_rivals($spec, $jobId) : []; // rivals in casino rankings, next to the job's own brands: named competitors, else made-up ones
    $spec['sample_ids'] = $rivals ? gen_materialise_brands($rivals, $spec['market'], $jobId, $spec['copy'] ?? 'demo') : [];
    $db->prepare('UPDATE jobs SET spec = ? WHERE id = ?')->execute([json_encode($spec, JSON_UNESCAPED_UNICODE), $jobId]);
    $old = [];
    $q = $db->prepare('SELECT id, plan FROM sites WHERE job_id = ?');
    $q->execute([$jobId]);
    foreach ($q->fetchAll() as $r) {
        $old[$r['id']] = json_decode($r['plan'], true);
    }
    $sites = gen_plan_job($jobId, $spec);
    $db->prepare('DELETE FROM sites WHERE job_id = ?')->execute([$jobId]);
    $ins = $db->prepare('INSERT INTO sites (id, job_id, n, type, brand, choice, plan, status, created) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $keep = [];
    foreach ($sites as $s) {
        $id = gen_site_id($jobId, $s['type'], $s['n']);
        if (isset($old[$id])) {
            $s['plan']['seed'] = $old[$id]['seed'];
            foreach (['preset', 'flip', 'hue'] as $k) {
                if (array_key_exists($k, $old[$id])) {
                    $s['plan'][$k] = $old[$id][$k];
                }
            }
        }
        $keep[$id] = true;
        $ins->execute([$id, $jobId, $s['n'], $s['type'], $s['brand'], json_encode($s['choice']), json_encode($s['plan']), 'planned', gen_now()]);
    }
    foreach (array_diff_key($old, $keep) as $id => $_) {
        gen_remove_files($id);
    }
    gen_spawn($jobId);
    return count($sites);
}

function gen_remove_files(string $id): void
{
    global $GEN_ROOT;
    if (!preg_match('/^j\d+-[a-z-]+-\d+$/', $id)) {
        return;
    }
    foreach (glob("$GEN_ROOT/dist/generated/$id/*") as $f) {
        if (is_dir($f)) { // a language version
            foreach (glob("$f/*") as $g) {
                @unlink($g);
            }
            @rmdir($f);
        } else {
            @unlink($f);
        }
    }
    @rmdir("$GEN_ROOT/dist/generated/$id");
    @unlink("$GEN_ROOT/data/configs/$id.json");
    foreach (glob("$GEN_ROOT/data/configs/$id.*.json") as $f) {
        @unlink($f);
    }
}

