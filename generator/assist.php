<?php
/**
 * The AI assistant on a site's preview (lib/textedit.js): the user asks in a chat, the model suggests new wording for
 * the texts in scope (one block's, or the whole site's), and the user applies the suggestions they want. Nothing is
 * saved here: applied suggestions go into the pencil panel and are saved with it (PUT sites/<id>/texts), so they are
 * the same edits as by hand (Reset, «Only edited» and the language rules apply).
 *
 * The request: the instructions (Settings → Prompts → «AI assistant»: the project information, the market rules, the
 * brand's figures, how to edit) as the system instruction, then the texts in scope, the chat so far and the message.
 * The instructions open every request of a site the same way, so Gemini reads them from its cache after the first one
 * (the answer reports how many input tokens were cached).
 */

require_once __DIR__ . '/content.php';
require_once __DIR__ . '/texts.php';
require_once __DIR__ . '/briefs.php';
require_once __DIR__ . '/projectfiles.php';

const GEN_ASSIST_MSG_MAX = 4000;   // characters of one chat message
const GEN_ASSIST_TURNS = 12;       // earlier chat messages sent with a request

/** The instructions for a site's assistant requests (the same for every request of the site). */
function gen_assist_system(PDO $db, array $site, array $cfg, array $job): string
{
    global $GEN_ROOT;
    $m = sx_json("$GEN_ROOT/markets/{$cfg['market']}.json");
    $loc = $cfg['locale'] ?? ($m['default_locale'] ?? 'en');
    $project = '';
    if (!empty($job['project_id'])) {
        $q = $db->prepare('SELECT info FROM projects WHERE id = ?');
        $q->execute([(int)$job['project_id']]);
        $info = gen_project_info(json_decode((string)$q->fetchColumn(), true) ?: []);
        $q->closeCursor();
        $project = gen_project_brief(['below' => 'none'] + (empty($site['job_id']) ? [] : ['sports' => gen_job_sports($db, (int)$site['job_id'])]) + $info, gen_pfiles_brief($db, (int)$job['project_id']));
        $project = preg_replace('/\n### Text below sections.*$/s', '', $project);
    }
    $bid = $site['brand'] ?: (($cfg['promote'] ?? false) ? ($cfg['featured'] ?? null) : null); // a ranking site: the brand it promotes
    $brand = $bid ? (['_id' => $bid] + (sx_brand_data($GEN_ROOT, 'operators.json')[$bid] ?? [])) : [];
    $v = $brand['verticals'] ?? [];
    $sports = in_array('sports', $v, true);
    $casino = (bool)array_intersect(['casino', 'live-casino'], $v);
    $multi = !empty($cfg['publisher']);
    $names = $multi ? array_filter(array_map(fn($id) => sx_brand_data($GEN_ROOT, 'operators.json')[$id]['name'] ?? null, (array)($cfg['brands'] ?? []))) : [];
    $facts = gen_content_brand_facts($brand, $cfg['market'], $m);
    return gen_prompt('assist.system', [ // the wording: Settings → Prompts (generator/prompts.php)
        'project' => $project, 'market_rules' => sx_ai_market_facts($m, $loc, $cfg['licence'] ?? []),
        'brand' => $brand['name'] ?? '', 'figures' => implode("\n", array_map(fn($k, $v) => "- $k: $v", array_keys($facts), $facts)),
        'products' => $sports && $casino ? 'sports betting and casino' : ($sports ? 'sports betting only (no casino)' : ($casino ? 'casino and live casino only (no sports betting)' : '')),
        'multi' => $multi, 'operators' => implode(', ', $names), 'site' => $cfg['site']['name'] ?? $site['id'], 'type' => $cfg['type'],
        'language' => sx_lang_for_ai($loc), 'locale' => $loc,
    ]);
}

/** Where a text is, for the model: «page «Как мы оцениваем» · criteria · title», «every page · footer», «brand BoostWin · verdict». */
function gen_assist_where(array $f): string
{
    $g = $f['group'];
    $where = str_starts_with($g, 'page:') ? 'page «' . ($f['group_label'] ?: substr($g, 5)) . '»' . ($f['template'] ? ' (one text for many pages)' : '')
        : (str_starts_with($g, 'brand:') ? 'brand ' . ($f['group_label'] ?: substr($g, 6)) . ' (its rating texts)'
        : ($g === 'strings' ? 'a label used across the site' : 'every page'));
    return implode(' · ', array_filter([$where, $f['section'] ?? '', implode(' ', array_map('strval', (array)($f['field'] ?? [])))], fn($x) => $x !== ''));
}

/** Placeholders and HTML tags a text must keep: ['{item}', '<p>', '</p>', …] in order. */
function gen_assist_marks(string $s): array
{
    preg_match_all('/\{\w+\}|<\/?[a-z][a-z0-9]*\b/i', $s, $m);
    return array_map('strtolower', $m[0]);
}

/** The chat so far, for the prompt: «User: …» / «You: …» lines. */
function gen_assist_chat(array $history): string
{
    $chat = [];
    foreach (array_slice($history, -GEN_ASSIST_TURNS) as $h) {
        $t = trim(mb_substr((string)($h['text'] ?? ''), 0, GEN_ASSIST_MSG_MAX));
        if ($t !== '') {
            $chat[] = (($h['role'] ?? '') === 'assistant' ? 'You' : 'User') . ': ' . $t;
        }
    }
    return $chat ? "## The chat so far\n\n" . implode("\n", $chat) . "\n\n" : '';
}

/**
 * One assistant request. $body: {message, history: [{role: user|assistant, text}], then either
 *   paths: [the texts in scope] (none: the whole site), scope: what they are («page «Главная»», «one block»), page: the page
 *   the user is on — answered with {reply, changes: [{path, text}], skipped: [{path, why}]};
 *   or main: {page, html}: a page's main text (the «Main text» editor) — answered with {reply, edits: [{find, replace}] or
 *   html: the whole new text, skipped}.
 * Both with tokens, input, cached, model.
 */
function gen_assist(PDO $db, array $row, array $body): array
{
    $msg = trim(mb_substr((string)($body['message'] ?? ''), 0, GEN_ASSIST_MSG_MAX));
    if ($msg === '') {
        throw new InvalidArgumentException('Write what to change.');
    }
    $spec = json_decode((string)$row['jspec'], true) ?: [];
    $site = array_diff_key($row, array_flip(['jname', 'jstatus', 'jmarket', 'jspec', 'jproject']));
    $cfg = gen_site_full_config($site + ['_no_text_edits' => true], $row['jmarket'], $spec['brand_ids'] ?? []);
    $job = ['project_id' => $row['jproject'] ?? null];
    $meta = ['project' => $job['project_id'], 'job' => (int)$row['job_id'], 'site' => $row['id'], 'kind' => 'assist', 'limit' => 'tok_assist', 'quick' => true];
    $chat = gen_assist_chat((array)($body['history'] ?? []));
    $line = fn($x) => trim(preg_replace('/\s+/', ' ', mb_substr((string)$x, 0, 300)));
    if (is_array($body['main'] ?? null)) {
        return gen_assist_main($db, $row, $site, $cfg, $job, $meta, $body['main'], $chat, $msg);
    }
    $fields = gen_txt_fields($site, $cfg, gen_txt_edits($row['text_edits']));
    $paths = array_values(array_filter((array)($body['paths'] ?? []), 'is_string'));
    if ($paths) {
        $fields = array_values(array_filter($fields, fn($f) => in_array($f['path'], $paths, true)));
        if (!$fields) {
            throw new InvalidArgumentException('There are no texts here the assistant can change.');
        }
    }
    $texts = [];
    foreach ($fields as $f) {
        $texts[$f['path']] = ['where' => gen_assist_where($f), 'text' => $f['text']];
    }
    $scope = $line($body['scope'] ?? '') ?: ($paths ? 'one block' : 'the whole site');
    $on = $line($body['page'] ?? '');
    $prompt = "## The texts ($scope)\n\n"
        . ($on !== '' ? "The user is looking at page «{$on}». Unless they say otherwise, their request is about the texts listed here. "
            . "Texts marked «a label used across the site» or «every page» show on every page: change them only when the user asks for it or the request clearly needs it.\n\n" : '')
        . "```json\n" . json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n```\n\n"
        . $chat . "## The user's message\n\n$msg";
    $r = gen_vertex_generate($prompt, gen_assist_system($db, $site, $cfg, $job), true, gen_vertex_max('tok_assist'), null, $meta);
    $a = gen_assist_json($r['text']);
    $changes = $skipped = [];
    foreach ((array)($a['changes'] ?? []) as $path => $text) {
        if (!isset($texts[$path]) || !is_string($text)) {
            $skipped[] = ['path' => (string)$path, 'why' => 'not one of the texts in scope'];
            continue;
        }
        $text = trim(str_replace("\r\n", "\n", $text));
        if ($text === '' || $text === $texts[$path]['text']) {
            continue;
        }
        if (mb_strlen($text) > GEN_TXT_MAX) {
            $skipped[] = ['path' => $path, 'why' => 'too long'];
            continue;
        }
        if (gen_assist_marks($text) !== gen_assist_marks($texts[$path]['text'])) { // a lost {placeholder} or a changed HTML structure would break the page
            $skipped[] = ['path' => $path, 'why' => 'placeholders or HTML tags changed'];
            continue;
        }
        $changes[] = ['path' => $path, 'text' => $text];
    }
    return ['reply' => trim((string)($a['reply'] ?? '')), 'changes' => $changes, 'skipped' => $skipped,
        'tokens' => $r['tokens'], 'input' => $r['input'], 'cached' => $r['cached'] ?? 0, 'model' => $r['model']];
}

/** The model's JSON answer, or an error the user can act on. */
function gen_assist_json(string $text): array
{
    $a = json_decode(preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($text)), true);
    if (!is_array($a)) {
        throw new RuntimeException('The AI answered in a form the generator cannot read. Try again.');
    }
    return $a;
}

/**
 * A page's main text: the model answers with small edits (an exact piece of the HTML and its replacement), which are
 * quick to write and to check, or with the whole new HTML for a rewrite. Saved by the editor as usual (the HTML is
 * cleaned there).
 */
function gen_assist_main(PDO $db, array $row, array $site, array $cfg, array $job, array $meta, array $main, string $chat, string $msg): array
{
    $html = str_replace("\r\n", "\n", (string)($main['html'] ?? ''));
    if (strlen($html) > 300000) {
        throw new InvalidArgumentException('The text is too long (300 KB at most).');
    }
    $pid = (string)($main['page'] ?? '');
    $pg = array_values(array_filter(gen_site_page_list($row['id']), fn($p) => $p['id'] === $pid))[0] ?? null;
    if (!$pg) {
        throw new InvalidArgumentException('No such page on this site.');
    }
    $name = trim((string)($pg['title'] ?? '')) ?: $pg['file'];
    $prompt = "## The main text of page «{$name}» (HTML)\n\nThe long text shown below the page's sections. "
        . ($html === '' ? "The page has no main text yet.\n\n" : "\n\n```html\n$html\n```\n\n")
        . $chat . "## The user's message\n\n$msg\n\n"
        . "## How to answer this request\n\nThis request is about the main text above, so answer with JSON only, in this shape instead: "
        . '{"reply": "<your short answer to the user>", "edits": [{"find": "<an exact piece of the HTML above, copied character for character, long enough to occur only once>", "replace": "<its new HTML>"}, …]}. '
        . 'For a new text, or when most of the text changes, give the whole new HTML instead of edits: {"reply": "…", "html": "<the whole text>"}. '
        . 'Write in the language of the text (the site\'s language when it is empty). Use only H2–H4, p, ul/ol/li, strong, em, a, table, blockquote; keep the links and pictures unless asked. No edits when nothing should change.';
    $r = gen_vertex_generate($prompt, gen_assist_system($db, $site, $cfg, $job), true, gen_vertex_max('tok_assist'), null, $meta);
    $a = gen_assist_json($r['text']);
    $edits = $skipped = [];
    $new = null;
    if (is_string($a['html'] ?? null) && trim($a['html']) !== '') {
        $new = trim(str_replace("\r\n", "\n", $a['html']));
    } else {
        foreach ((array)($a['edits'] ?? []) as $e) {
            $find = str_replace("\r\n", "\n", (string)($e['find'] ?? ''));
            $rep = str_replace("\r\n", "\n", (string)($e['replace'] ?? ''));
            if ($find === '' || $find === $rep) {
                continue;
            }
            $n = substr_count($html, $find);
            if ($n !== 1) { // the edit must say exactly where it goes
                $skipped[] = ['path' => mb_substr(strip_tags($find), 0, 60), 'why' => $n ? 'found more than once' : 'not found in the text'];
                continue;
            }
            $edits[] = ['find' => $find, 'replace' => $rep];
        }
    }
    return ['reply' => trim((string)($a['reply'] ?? '')), 'edits' => $edits, 'html' => $new, 'skipped' => $skipped,
        'tokens' => $r['tokens'], 'input' => $r['input'], 'cached' => $r['cached'] ?? 0, 'model' => $r['model']];
}
