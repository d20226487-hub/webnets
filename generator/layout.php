<?php
/**
 * Layout check and fixer: after a job's sites are built and checked for difference, each site's pages are opened at
 * phone, tablet and desktop width in headless Chromium (generator/layout.py, generator/layout.js) and looked over for
 * what a visitor sees as broken: text sticking out of its card, cut text and buttons, text under another element,
 * sideways scrolling, fixed bars (header, bottom bar) partly off the screen.
 * A site with problems is rebuilt with the layouts of the blocks at fault set aside (plan "avoid": "block:variant";
 * the engine picks another layout of the same block, lib/blueprint.php sx_choose_variant) and checked again; the
 * rebuild is kept when it has fewer problems, else the site goes back to how it was. What is left shows on the site's
 * card (checks.layout). A glitch that comes back on many sites is a fault in the block itself: fix it there.
 */

const GEN_LAYOUT_TRIES = 2; // rebuilds per site
const GEN_LAYOUT_KINDS = ['hscroll', 'out', 'overflow', 'cut', 'covered', 'fixed'];

/** Runs the check on built sites: {id: {issues: [...], pages: [...], ms} or {error}}. Throws when Chromium fails to start. */
function gen_layout_check(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $cmd = 'python3 ' . escapeshellarg(__DIR__ . '/layout.py') . ' ' . implode(' ', array_map('escapeshellarg', $ids)) . ' 2>&1';
    exec($cmd, $out, $code);
    $json = json_decode((string)end($out), true);
    if ($code !== 0 || !is_array($json)) {
        throw new RuntimeException('Layout check failed: ' . trim(implode("\n", array_slice($out, -3))));
    }
    return $json;
}

/**
 * The problems of one check, each once: the same element with the same problem on several pages or widths is one
 * problem with a list of pages and widths ("p" phone, "t" tablet, "d" desktop). Largest first.
 */
function gen_layout_issues(array $raw): array
{
    $by = [];
    foreach ($raw as $i) {
        if (!in_array($i['k'] ?? '', GEN_LAYOUT_KINDS, true)) {
            continue;
        }
        $key = $i['k'] . '|' . ($i['b'] ?? '') . '|' . ($i['el'] ?? '') . '|' . mb_substr($i['t'] ?? '', 0, 20);
        $by[$key] ??= ['k' => $i['k'], 'b' => $i['b'] ?? '', 'el' => $i['el'] ?? '', 't' => $i['t'] ?? '', 'px' => 0, 'pages' => [], 'w' => []];
        $by[$key]['px'] = max($by[$key]['px'], (int)($i['px'] ?? 0));
        $by[$key]['pages'][$i['p'] ?? ''] = true;
        $by[$key]['w'][$i['w'] ?? ''] = true;
    }
    $order = ['p' => 0, 't' => 1, 'd' => 2];
    $list = array_map(function ($x) use ($order) {
        $x['pages'] = array_keys($x['pages']);
        $x['w'] = array_keys($x['w']);
        usort($x['w'], fn($a, $b) => ($order[$a] ?? 9) <=> ($order[$b] ?? 9));
        return $x;
    }, array_values($by));
    usort($list, fn($a, $b) => $b['px'] <=> $a['px']);
    return $list;
}

/** The block layouts at fault ("block:variant"), most problems first. */
function gen_layout_blocks(array $issues): array
{
    $n = [];
    foreach ($issues as $i) {
        if (preg_match('/^[a-z0-9-]+:[a-z0-9-]+$/', $i['b'])) {
            $n[$i['b']] = ($n[$i['b']] ?? 0) + 1;
        }
    }
    arsort($n);
    return array_keys($n);
}

/** What the site card shows: {issues (at most 12), count, fixed (layouts set aside), checked, error}. */
function gen_layout_result(?array $issues, array $fixed, ?string $error = null, int $tries = 0): array
{
    return ['issues' => array_slice($issues ?? [], 0, 12), 'count' => count($issues ?? []), 'fixed' => array_values($fixed), 'tries' => $tries,
        'error' => $error, 'checked' => gen_now()];
}

/**
 * The check and the fixes for the sites a worker built ($state: id => ['site' => row, …]; only those in $fix are rebuilt,
 * the others, refreshed with their design kept, are only checked). $rebuild(site row, plan)
 * builds an attempt and returns its result (or null); $store(id, plan, attempt result) keeps a fixed build. Returns
 * {id: layout result}; nothing when Chromium is missing.
 */
function gen_layout_run(array $state, array $fix, callable $rebuild, callable $store): array
{
    if (!$state) {
        return [];
    }
    $db = gen_db();
    $first = gen_layout_check(array_keys($state));
    $out = [];
    foreach ($state as $id => $st) {
        $r = $first[$id] ?? null;
        if (!$r || isset($r['error'])) {
            $out[$id] = gen_layout_result(null, [], $r['error'] ?? 'The site was not checked.');
            continue;
        }
        $issues = gen_layout_issues($r['issues'] ?? []);
        $q = $db->prepare('SELECT plan FROM sites WHERE id = ?');
        $q->execute([$id]);
        $plan = json_decode((string)$q->fetchColumn(), true) ?: [];
        $fixed = [];
        $tries = 0;
        while ($issues && $tries < GEN_LAYOUT_TRIES && in_array($id, $fix, true)) {
            $new = array_values(array_diff(gen_layout_blocks($issues), $plan['avoid'] ?? []));
            if (!$new) {
                break; // only problems outside blocks, or layouts already set aside: nothing left to swap
            }
            $try = $plan;
            $try['avoid'] = array_values(array_unique(array_merge($plan['avoid'] ?? [], $new)));
            $tries++;
            $res = $rebuild($st['site'], $try);
            $again = $res ? (gen_layout_check([$id])[$id] ?? null) : null;
            $left = $again && !isset($again['error']) ? gen_layout_issues($again['issues'] ?? []) : null;
            if ($left !== null && count($left) < count($issues)) {
                $plan = $try;
                $issues = $left;
                $fixed = array_merge($fixed, $new);
                $store($id, $plan, $res);
                continue;
            }
            $rebuild($st['site'], $plan); // no better: the site as it was
            break;
        }
        $out[$id] = gen_layout_result($issues, $fixed, null, $tries);
    }
    return $out;
}
