<?php
/**
 * The generator UI's version: a stamp of the files the page is built from (index.php and what it inlines). The page
 * carries it, and so does every API response (header X-Gen-UI), so a tab opened before an update notices it and reloads
 * on its next move (generator/index.php, «uiStale»), instead of running old code against the new server.
 */
function gen_ui_version(): string
{
    static $v = null;
    if ($v === null) {
        $sig = '';
        foreach (['index.php', 'docs.html', 'markets.js', 'languages.js', 'slots.js', 'sports.js', 'types.js', 'docs.js'] as $f) {
            $p = __DIR__ . "/$f";
            $sig .= $f . (is_file($p) ? filemtime($p) . ':' . filesize($p) : '-') . '|';
        }
        $v = substr(md5($sig), 0, 12);
    }
    return $v;
}
