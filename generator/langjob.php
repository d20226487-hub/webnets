<?php
/** Background translation of languages (generator/languages.php), started by the API; one at a time. */
require __DIR__ . '/lib.php';
require_once __DIR__ . '/vertex.php';
require_once __DIR__ . '/languages.php';
set_time_limit(0);
$lock = gen_lock_open(gen_lang_lock());
if (!flock($lock, LOCK_EX | LOCK_NB)) { // the run going on picks up the newly queued language
    exit(0);
}
gen_lang_work();
flock($lock, LOCK_UN);
