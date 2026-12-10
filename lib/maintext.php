<?php
/**
 * The page's main text (block main-text): HTML as an editor or an AI wrote it, cleaned to what the site's design can
 * show, then split into an intro and H2 sections for the block's layouts.
 *
 * Kept: h2, h3, h4, p, ul, ol, li, strong, em, a, br, blockquote, table (thead, tbody, tr, th, td), figure, img, figcaption.
 * Changed: h1 becomes h2 (on sites whose H1 comes from the main text, the first h1 stays: the page's H1); h5 becomes h3,
 * h6 becomes h4; b becomes strong, i becomes em; div, span, section and the like are unwrapped
 * (their text stays); an image outside a figure gets one. Removed with their content: script, style, iframe, form and
 * other embeds. Attributes: only a[href] (page:<id> for this site's pages, https://, #anchor), img[src, alt] and
 * th/td[colspan, rowspan]; styles, classes and ids go, so the site's own design applies. Unclosed tags are closed.
 */

const SX_MT_KEEP = ['h1', 'h2', 'h3', 'h4', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'a', 'br', 'blockquote', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'figure', 'img', 'figcaption'];
const SX_MT_RENAME = ['h5' => 'h3', 'h6' => 'h4', 'b' => 'strong', 'i' => 'em'];
const SX_MT_DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'select', 'textarea', 'noscript', 'template', 'svg', 'video', 'audio', 'canvas', 'head', 'title', 'meta', 'link'];

/** Cleaned HTML of the main text ('' when it has no text). */
function sx_mt_clean(string $html): string
{
    if (trim(strip_tags($html, '<img>')) === '') {
        return '';
    }
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body><div id="sxmt">' . $html . '</div></body>', LIBXML_NONET);
    libxml_clear_errors();
    $root = $doc->getElementById('sxmt');
    SX::$once['mt_h1'] = !sx_mt_h1_from_text(); // the page's H1 is the first h1 of the text, when the site takes it from there
    $out = sx_mt_children($root);
    $out = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#u', '', $out); // empty paragraphs
    return trim($out);
}

/** Whether the site's H1 comes from the main text (job setting «H1»), not from the top block. */
function sx_mt_h1_from_text(): bool
{
    return (SX::$ctx['h1_from'] ?? 'top') === 'text';
}

/** The cleaned HTML of a node's children. */
function sx_mt_children(DOMNode $node): string
{
    $out = '';
    foreach ($node->childNodes as $c) {
        $out .= sx_mt_node($c);
    }
    return $out;
}

function sx_mt_node(DOMNode $n): string
{
    if ($n instanceof DOMText) {
        return htmlspecialchars($n->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);
    }
    if (!$n instanceof DOMElement) {
        return '';
    }
    $tag = strtolower($n->tagName);
    if (in_array($tag, SX_MT_DROP, true)) {
        return '';
    }
    $tag = SX_MT_RENAME[$tag] ?? $tag;
    if ($tag === 'h1') { // one H1 per page: the text's first, on sites that take it from the text; else a section heading
        $tag = empty(SX::$once['mt_h1']) ? 'h1' : 'h2';
        SX::$once['mt_h1'] = true;
    }
    if (!in_array($tag, SX_MT_KEEP, true)) {
        return sx_mt_children($n); // a wrapper: its content stays
    }
    if ($tag === 'br') {
        return '<br>';
    }
    if ($tag === 'img') {
        $src = trim($n->getAttribute('src'));
        if (!preg_match('#^(https://|img/|/)#', $src)) {
            return ''; // data: and other addresses are not kept
        }
        $img = '<img src="' . e($src) . '" alt="' . e(trim($n->getAttribute('alt'))) . '" loading="lazy" decoding="async">';
        return $n->parentNode instanceof DOMElement && strtolower($n->parentNode->tagName) === 'figure' ? $img : '<figure>' . $img . '</figure>';
    }
    $attrs = '';
    if ($tag === 'a') {
        $href = trim($n->getAttribute('href'));
        if (str_starts_with($href, 'page:')) { // a page the site does not have: the words stay, the link goes
            $attrs = isset(sx_pages()[substr($href, 5)]) ? ' href="' . sx_url(sx_page_url(substr($href, 5))) . '"' : '';
        } elseif (preg_match('#^(https://|\#)#', $href)) {
            $attrs = ' href="' . e($href) . '"' . ($href[0] === '#' ? '' : ' rel="noopener" target="_blank"');
        }
        if ($attrs === '') {
            return sx_mt_children($n);
        }
    }
    if ($tag === 'th' || $tag === 'td') {
        foreach (['colspan', 'rowspan'] as $a) {
            if (($v = (int)$n->getAttribute($a)) > 1) {
                $attrs .= " $a=\"$v\"";
            }
        }
    }
    $inner = sx_mt_children($n);
    if ($tag === 'figure' && !str_contains($inner, '<img')) {
        return $inner; // a figure without a picture: just its text
    }
    if (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
        $inner = trim(preg_replace('#</?(h1|h2|h3|h4|p|ul|ol|li|blockquote|figure|table)[^>]*>#', ' ', $inner)); // headings hold text only
    }
    return "<$tag$attrs>$inner</$tag>";
}

/** Words in a piece of HTML. */
function sx_mt_words(string $html): int
{
    return count(preg_split('/\s+/u', trim(strip_tags($html)), -1, PREG_SPLIT_NO_EMPTY));
}

/**
 * The cleaned text as a title, an intro and its H2 sections: ['title' => section or null, 'intro' => html, 'sections' => [['id', 'title' (html), 'text', 'body' => html], …]].
 * A text that opens with a heading before any paragraph has that heading as its title and the part under it as the intro.
 * Section ids are made from the titles, as the prose block's contents links are.
 */
function sx_mt_split(string $html): array
{
    $h1 = null;
    if (preg_match('#<h1>(.*?)</h1>#s', $html, $m)) { // the page's H1 (sites that take it from the text): the text's title, where it was
        $h1 = trim($m[1]);
        $html = str_replace($m[0], '', $html);
    }
    $parts = preg_split('#<h2>(.*?)</h2>#s', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = ['h1' => $h1, 'title' => null, 'intro' => trim($parts[0]), 'sections' => []];
    $seen = [];
    for ($i = 1; $i < count($parts); $i += 2) {
        $text = trim(html_entity_decode(strip_tags($parts[$i]), ENT_QUOTES | ENT_HTML5));
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', preg_replace("/['’]/u", ' ', $text)) ?: '';
        $id = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(preg_replace('/[\'"`^~]/', '', $ascii))), '-') ?: 'part-' . ($i + 1) / 2;
        $id = isset($seen[$id]) ? $id . '-' . ($i + 1) / 2 : $id;
        $seen[$id] = true;
        $out['sections'][] = ['id' => $id, 'title' => trim($parts[$i]), 'text' => $text, 'body' => trim($parts[$i + 1] ?? '')];
    }
    if ($h1 === null && $out['intro'] === '' && count($out['sections']) > 1) { // the text opens with a heading (often its H1): the text's title, its first part the intro
        $first = array_shift($out['sections']);
        $out['title'] = $first;
        $out['intro'] = $first['body'];
    }
    return $out;
}

/** The top-level elements of a piece of cleaned HTML, in order (text between them is kept with the next one). */
function sx_mt_elements(string $html): array
{
    if (trim($html) === '') {
        return [];
    }
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body><div id="sxmt">' . $html . '</div></body>', LIBXML_NONET);
    libxml_clear_errors();
    $out = [];
    foreach ($doc->getElementById('sxmt')->childNodes as $c) {
        $h = trim($c instanceof DOMText ? htmlspecialchars($c->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8', false) : (string)$doc->saveHTML($c));
        if ($h !== '') {
            $out[] = $h;
        }
    }
    return $out;
}

/** The first sentence of a piece of HTML, as plain text (for the summary list). */
function sx_mt_first_sentence(string $html, int $max = 180): string
{
    $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('</', ' </', $html)), ENT_QUOTES | ENT_HTML5)));
    if (preg_match('/^(.{20,}?[.!?…])(\s|$)/u', $t, $m)) {
        $t = $m[1];
    }
    return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
}

/**
 * A card's preview: about $budget words from the start of a section, and the rest, so a card opens short whatever the
 * section starts with. ['preview' => html, 'rest' => html]. A long paragraph is cut after a sentence (the rest of it
 * continues as its own paragraph), a long list after its first items (a numbered list goes on with start="…"), a
 * subheading comes with the text under it, and a table or picture is never in the preview.
 */
function sx_mt_preview(string $body, int $budget = 50): array
{
    $els = sx_mt_elements($body);
    $pre = [];
    $pending = []; // subheadings waiting for their text
    $words = 0;
    $i = 0;
    for (; $i < count($els); $i++) {
        $x = $els[$i];
        $tag = preg_match('/^<([a-z0-9]+)/i', $x, $m) ? strtolower($m[1]) : 'p';
        if (in_array($tag, ['table', 'figure', 'img'], true)) {
            break;
        }
        if (in_array($tag, ['h2', 'h3', 'h4'], true)) {
            $pending[] = $x;
            continue;
        }
        $n = sx_mt_words($x);
        if ($words + $n <= $budget * 1.3) { // whole
            array_push($pre, ...array_merge($pending, [$x]));
            $pending = [];
            $words += $n;
            if ($words >= $budget * 0.7) {
                $i++;
                break;
            }
            continue;
        }
        $cut = in_array($tag, ['ul', 'ol'], true) ? sx_mt_cut_list($x, $tag, $budget - $words) : sx_mt_cut_text($x, $tag, $budget - $words);
        if ($cut) {
            array_push($pre, ...array_merge($pending, [$cut[0]]));
            $pending = [];
            $els[$i] = $cut[1]; // its rest opens the hidden part
        }
        break;
    }
    $rest = array_merge($pending, array_slice($els, $i));
    return ['preview' => implode('', $pre), 'rest' => implode('', $rest)];
}

/** A paragraph or quote cut after the sentence that reaches about $budget words: [start, rest] or null. */
function sx_mt_cut_text(string $x, string $tag, int $budget): ?array
{
    if (!preg_match('/^(<' . $tag . '\b[^>]*>)(.*)(<\/' . $tag . '>)$/is', $x, $m)) {
        return null;
    }
    [, $open, $inner, $close] = $m;
    $points = $spaces = [];
    $depth = 0;
    $pos = 0;
    foreach (preg_split('/(<[^>]+>)/', $inner, -1, PREG_SPLIT_DELIM_CAPTURE) as $tok) {
        if ($tok !== '' && $tok[0] === '<') {
            if (!preg_match('#^<(br|img)\b#i', $tok)) {
                $depth += $tok[1] === '/' ? -1 : 1;
            }
        } elseif ($depth === 0 && preg_match_all('/[.!?…]+[»")]*(?=\s+\S)/u', $tok, $mm, PREG_OFFSET_CAPTURE)) { // sentence ends outside bold, links…
            foreach ($mm[0] as [$s, $o]) {
                $points[] = $pos + $o + strlen($s);
            }
        }
        if ($tok !== '' && $tok[0] !== '<' && $depth === 0 && preg_match_all('/\s+/u', $tok, $mm, PREG_OFFSET_CAPTURE)) { // word breaks, for a sentence too long to show whole
            foreach ($mm[0] as [$s, $o]) {
                $spaces[] = $pos + $o;
            }
        }
        $pos += strlen($tok);
    }
    $pick = function (array $points) use ($inner, $budget) {
        $best = null;
        foreach ($points as $p) {
            $n = sx_mt_words(substr($inner, 0, $p));
            if ($n > $budget && $best !== null) {
                break;
            }
            $best = $p;
            if ($n >= $budget * 0.6) {
                break;
            }
        }
        return $best;
    };
    $best = $pick($points);
    if ($best === null || sx_mt_words(substr($inner, 0, $best)) > $budget * 2) { // no sentence end in reach: at a word, mid-sentence
        $best = $pick($spaces);
    }
    if ($best === null || trim(strip_tags(substr($inner, $best))) === '') {
        return null;
    }
    return [$open . trim(substr($inner, 0, $best)) . $close, $open . trim(substr($inner, $best)) . $close];
}

/** A list cut after its first items (about $budget words, 2–3 items): [start, rest] or null. */
function sx_mt_cut_list(string $x, string $tag, int $budget): ?array
{
    if (!preg_match('/^<' . $tag . '\b[^>]*>(.*)<\/' . $tag . '>$/is', $x, $m)) {
        return null;
    }
    $items = sx_mt_elements($m[1]);
    if (count($items) < 4) {
        return null;
    }
    $take = 0;
    $n = 0;
    foreach ($items as $it) {
        if ($take >= 3 || ($take >= 1 && $n + sx_mt_words($it) > max($budget, 20))) {
            break;
        }
        $n += sx_mt_words($it);
        $take++;
    }
    $start = $tag === 'ol' ? ' start="' . ($take + 1) . '"' : '';
    return ["<$tag>" . implode('', array_slice($items, 0, $take)) . "</$tag>", "<$tag$start>" . implode('', array_slice($items, $take)) . "</$tag>"];
}
