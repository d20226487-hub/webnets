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
        $project = gen_project_brief(['below' => 'none'] + $info, gen_pfiles_brief($db, (int)$job['project_id']));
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
        'language' => sx_brief_lang($loc), 'locale' => $loc,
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

/**
 * One assistant request. $body: {message, history: [{role: user|assistant, text}], paths: [the block's paths] (none: the
 * whole site)}. Returns {reply, changes: [{path, text}], skipped: [{path, why}], tokens, cached, model}.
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
    $fields = gen_txt_fields($site, $cfg, gen_txt_edits($row['text_edits']));
    $paths = array_values(array_filter((array)($body['paths'] ?? []), 'is_string'));
    if ($paths) {
        $fields = array_values(array_filter($fields, fn($f) => in_array($f['path'], $paths, true)));
        if (!$fields) {
            throw new InvalidArgumentException('This block has no texts the assistant can change.');
        }
    }
    $texts = [];
    foreach ($fields as $f) {
        $texts[$f['path']] = ['where' => gen_assist_where($f), 'text' => $f['text']];
    }
    $chat = [];
    foreach (array_slice((array)($body['history'] ?? []), -GEN_ASSIST_TURNS) as $h) {
        $t = trim(mb_substr((string)($h['text'] ?? ''), 0, GEN_ASSIST_MSG_MAX));
        if ($t !== '') {
            $chat[] = (($h['role'] ?? '') === 'assistant' ? 'You' : 'User') . ': ' . $t;
        }
    }
    $prompt = '## The texts (' . ($paths ? 'one block' : 'the whole site') . ")\n\n```json\n" . json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n```\n\n"
        . ($chat ? "## The chat so far\n\n" . implode("\n", $chat) . "\n\n" : '')
        . "## The user's message\n\n$msg";
    $job = ['project_id' => $row['jproject'] ?? null];
    $r = gen_vertex_generate($prompt, gen_assist_system($db, $site, $cfg, $job), true, gen_vertex_max('tok_assist'), null,
        ['project' => $job['project_id'], 'job' => (int)$row['job_id'], 'site' => $row['id'], 'kind' => 'assist', 'limit' => 'tok_assist']);
    $a = json_decode(preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($r['text'])), true);
    if (!is_array($a)) {
        throw new RuntimeException('The AI answered in a form the generator cannot read. Try again.');
    }
    $changes = $skipped = [];
    foreach ((array)($a['changes'] ?? []) as $path => $text) {
        if (!isset($texts[$path]) || !is_string($text)) {
            $skipped[] = ['path' => (string)$path, 'why' => 'not a text of this ' . ($paths ? 'block' : 'site')];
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
