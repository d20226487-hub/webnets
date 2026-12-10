<?php
/**
 * The page's main text in one of five layouts (lib/maintext.php cleans and splits it):
 *   article    the whole text; a contents list when it has 3+ sections (not on sidebar sites)
 *   more       the start of the text, the rest behind «Read the full text»
 *   accordion  the intro, then each H2 section closed under its heading (the first open; several can be open)
 *   digest     «In brief»: each section's heading and first sentence, then the intro and the full text behind a button
 *   cards      the sections as cards (two columns on wide screens); a long card shows about 50 words and «Read more»; a card with a table is full width
 * Hidden parts are <details>: no script, the text stays in the page. Short texts (under 250 words) always show whole.
 * Each site also gets its own heading style, background, toggle and icon (seeded).
 */
require_once SX::$ctx['root'] . '/lib/maintext.php';
$html = sx_mt_clean((string)($props['html'] ?? ''));
if ($html === '') {
    return;
}
$parts = sx_mt_split($html);
$secs = $parts['sections'];
$words = sx_mt_words($html);
$short = $words < 250;
if (in_array($variant, ['accordion', 'digest', 'cards'], true) && count($secs) < ($variant === 'digest' ? 3 : 2)) { // too few sections for the layout
    $variant = $short ? 'article' : 'more';
}
if ($short && in_array($variant, ['more', 'digest'], true)) {
    $variant = 'article';
}
$c = fn($el) => cls('mtext', $el);
$mods = [['mtext', null, $variant], ['mtext', null, 'h-' . sx_pick(['plain', 'num', 'line', 'bar'], 'mtext.heading')],
    ['mtext', null, 's-' . sx_pick(['plain', 'panel'], 'mtext.surface')], ['mtext', null, 't-' . sx_pick(['button', 'link'], 'mtext.toggle')],
    ['mtext', null, 'i-' . sx_pick(['plus', 'chev'], 'mtext.icon')]];
$h2 = fn(array $s) => '<h2 id="' . e($s['id']) . '" class="' . $c('h') . '">' . $s['title'] . '</h2>';
$toggle = fn(string $open) => '<summary class="' . $c('toggle') . '"><span class="' . $c('open') . '">' . e(t($open)) . '</span><span class="' . $c('close') . '">'
    . e(t('main.less')) . '</span></summary>';
$top = $parts['h1'] !== null ? '<h1 class="' . $c('title') . '">' . $parts['h1'] . '</h1>' // the page's H1 (sites that take it from the text)
    : ($parts['title'] ? '<h2 id="' . e($parts['title']['id']) . '" class="' . $c('title') . '">' . $parts['title']['title'] . '</h2>' : ''); // the text's own title, always shown
$full = $parts['intro'] . implode('', array_map(fn($s) => $h2($s) . $s['body'], $secs));

$out = $top;
if ($variant === 'article') {
    if (count($secs) >= 3 && sx_ctx('nav_style') !== 'sidebar') {
        $out .= '<nav class="' . $c('toc') . '" aria-label="' . e(t('toc')) . '"><p class="' . $c('toc-title') . '">' . e(t('toc')) . '</p><ol>'
            . implode('', array_map(fn($s) => '<li><a href="#' . e($s['id']) . '">' . e($s['text']) . '</a></li>', $secs)) . '</ol></nav>';
    }
    $out .= '<div class="' . $c('body') . '">' . $full . '</div>';
} elseif ($variant === 'more') {
    // the start: whole elements up to about 90 words (at least two), never ending on a heading
    $els = [];
    foreach (sx_mt_elements($parts['intro']) as $x) {
        $els[] = $x;
    }
    foreach ($secs as $s) {
        $els[] = $h2($s);
        foreach (sx_mt_elements($s['body']) as $x) {
            $els[] = $x;
        }
    }
    $n = 0;
    $seen = 0;
    foreach ($els as $i => $x) {
        $n = $i + 1;
        $seen += sx_mt_words($x);
        if ($seen >= 90 && $n >= 2) {
            break;
        }
    }
    while ($n > 1 && preg_match('#^<h[23]\b#', $els[$n - 1])) {
        $n--;
    }
    $out .= '<div class="' . $c('body') . '">' . implode('', array_slice($els, 0, $n)) . '</div>';
    $rest = implode('', array_slice($els, $n));
    if ($rest !== '') {
        $out .= '<details class="' . $c('more') . '">' . $toggle('main.more') . '<div class="' . $c('body') . '">' . $rest . '</div></details>';
    }
} elseif ($variant === 'accordion') {
    if ($parts['intro'] !== '') {
        $out .= '<div class="' . $c('body') . '">' . $parts['intro'] . '</div>';
    }
    $out .= '<div class="' . $c('acc') . '">';
    foreach ($secs as $i => $s) {
        $out .= '<details class="' . $c('item') . '"' . ($i === 0 ? ' open' : '') . '><summary class="' . $c('head') . '">' . $h2($s) . '</summary>'
            . '<div class="' . $c('body') . '">' . $s['body'] . '</div></details>';
    }
    $out .= '</div>';
} elseif ($variant === 'digest') {
    $out .= '<div class="' . $c('digest') . '"><p class="' . $c('digest-title') . '">' . e(t('main.digest')) . '</p><ul>'
        . implode('', array_map(fn($s) => '<li><strong>' . e($s['text']) . '</strong> — ' . e(sx_mt_first_sentence($s['body'])) . '</li>', $secs)) . '</ul></div>';
    if ($parts['intro'] !== '') {
        $out .= '<div class="' . $c('body') . '">' . $parts['intro'] . '</div>';
    }
    $out .= '<details class="' . $c('more') . '">' . $toggle('main.more') . '<div class="' . $c('body') . '">'
        . implode('', array_map(fn($s) => $h2($s) . $s['body'], $secs)) . '</div></details>';
} else { // cards
    if ($parts['intro'] !== '') {
        $out .= '<div class="' . $c('body') . '">' . $parts['intro'] . '</div>';
    }
    $out .= '<div class="' . $c('cards') . '">';
    foreach ($secs as $s) {
        $card = $h2($s);
        $table = str_contains($s['body'], '<table');
        $p = sx_mt_words($s['body']) > 90 || $table ? sx_mt_preview($s['body']) : ['preview' => $s['body'], 'rest' => ''];
        $card .= $p['preview'];
        if ($p['rest'] !== '') { // about 50 words show, the rest under «Read more»
            $card .= '<details class="' . $c('more') . '">' . $toggle('main.more_card') . '<div class="' . $c('body') . '">' . $p['rest'] . '</div></details>';
        }
        $out .= '<article class="' . cx(['mtext', 'card'], ...($table ? [['mtext', 'card', 'wide']] : [])) . '"><div class="' . $c('body') . '">' . $card . '</div></article>'; // a table needs the full width
    }
    $out .= '</div>';
}
?>
<section class="<?= cx('mtext', ...$mods) ?>">
  <div class="<?= cx('container', ['mtext', 'inner']) ?>"><?= $out ?></div>
</section>
