<?php
/**
 * Main texts of a site's pages (block main-text): storage per language, and their pictures kept with the site.
 *
 * Stored in sites.main_text as JSON: {page id: html, …} for the main language, and {"@<lang>": {page id: html, …}}
 * for each language version (multi-language jobs).
 *
 * Pictures: a text's <img src="https://…"> is downloaded once when the text is saved (gen_mt_fetch_images) into
 * data/media/; when the site is built, each picture a text uses is copied into the site's img/ folder as
 * img/mt-<hash>.<ext> and the text points there (gen_mt_localize, gen_mt_copy), so the pictures are in the zip and load
 * from the site's own domain. A picture that could not be downloaded keeps its https:// address.
 */

const GEN_MT_IMG_MAX = 8 * 1024 * 1024; // bytes per picture
const GEN_MT_IMG_TYPES = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp'];

/** The stored JSON as ['' => [page => html] (main language), '<lang>' => [page => html], …]. */
function gen_mt_parse(?string $raw): array
{
    $out = ['' => []];
    foreach (json_decode((string)$raw, true) ?: [] as $k => $v) {
        if (is_string($v)) {
            $out[''][$k] = $v;
        } elseif (is_array($v) && str_starts_with((string)$k, '@')) {
            $out[substr($k, 1)] = array_filter($v, 'is_string');
        }
    }
    return $out;
}

/** The parsed texts back to the stored JSON, or null when there are none. */
function gen_mt_store(array $t): ?string
{
    $out = $t[''] ?? [];
    foreach ($t as $lang => $pages) {
        if ($lang !== '' && $pages) {
            $out['@' . $lang] = $pages;
        }
    }
    return $out ? json_encode($out, JSON_UNESCAPED_UNICODE) : null;
}

/** The https:// picture addresses in a text. */
function gen_mt_image_urls(string $html): array
{
    preg_match_all('/<img\b[^>]*?\bsrc\s*=\s*["\']?\s*(https:\/\/[^"\'\s>]+)/i', $html, $m);
    return array_values(array_unique(array_map(fn($u) => html_entity_decode($u, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $m[1])));
}

/** Where a downloaded picture is kept: [path without extension]; the file is <base>.<ext>. */
function gen_mt_media_base(string $url): string
{
    global $GEN_ROOT;
    return "$GEN_ROOT/data/media/" . substr(sha1($url), 0, 16);
}

/** The downloaded file of a picture address, or null. */
function gen_mt_media_file(string $url): ?string
{
    foreach (GEN_MT_IMG_TYPES as $ext) {
        if (is_file($f = gen_mt_media_base($url) . ".$ext")) {
            return $f;
        }
    }
    return null;
}

/**
 * Downloads the pictures of a text that are not downloaded yet. Returns the problems, one line per picture that
 * could not be downloaded (it keeps its https:// address on the site).
 */
function gen_mt_fetch_images(string $html): array
{
    $errors = [];
    foreach (gen_mt_image_urls($html) as $url) {
        if (gen_mt_media_file($url)) {
            continue;
        }
        $err = gen_mt_fetch_one($url);
        if ($err !== null) {
            $errors[] = "$url: $err";
        }
    }
    return $errors;
}

/** Downloads one picture; null on success, else the reason. */
function gen_mt_fetch_one(string $url): ?string
{
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) {
        return 'not a valid address';
    }
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    if (!$ips) {
        return 'the server is not found';
    }
    foreach ($ips as $ip) { // only public servers: not this machine or its local network
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return 'a local address';
        }
    }
    $ch = curl_init($url);
    $body = '';
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; site-builder)',
        CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body) {
            $body .= $chunk;
            return strlen($body) > GEN_MT_IMG_MAX ? 0 : strlen($chunk); // too big: stop
        },
    ]);
    $ok = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $cerr = curl_error($ch);
    curl_close($ch);
    if (strlen($body) > GEN_MT_IMG_MAX) {
        return 'larger than 8 MB';
    }
    if (!$ok) {
        return $cerr ?: 'download failed';
    }
    if ($code !== 200) {
        return "the server answered $code";
    }
    $info = @getimagesizefromstring($body);
    $ext = $info ? (GEN_MT_IMG_TYPES[$info[2]] ?? null) : null;
    if (!$ext) {
        return 'not a JPEG, PNG, GIF or WebP picture';
    }
    gen_mkdir(dirname(gen_mt_media_base($url)));
    $f = gen_mt_media_base($url) . ".$ext";
    file_put_contents("$f.part", $body);
    rename("$f.part", $f);
    return null;
}

/**
 * Points the downloaded pictures of the texts ([page => html]) to the site's img/ folder.
 * Returns [texts, [file name in img/ => downloaded file]].
 */
function gen_mt_localize(array $texts): array
{
    $used = [];
    foreach ($texts as $page => $html) {
        $texts[$page] = preg_replace_callback('/(<img\b[^>]*?\bsrc\s*=\s*["\']?\s*)(https:\/\/[^"\'\s>]+)/i', function ($m) use (&$used) {
            $f = gen_mt_media_file(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (!$f) {
                return $m[0];
            }
            $name = 'mt-' . basename($f);
            $used[$name] = $f;
            return $m[1] . "img/$name";
        }, $html);
    }
    return [$texts, $used];
}

/** The pictures the site's texts use, copied into its img/ folder (an earlier build's are removed first). */
function gen_mt_copy(string $siteId, array $used): void
{
    global $GEN_ROOT;
    $dir = "$GEN_ROOT/dist/generated/$siteId/img";
    foreach (glob("$dir/mt-*") ?: [] as $old) {
        if (!isset($used[basename($old)])) {
            @unlink($old);
        }
    }
    if ($used) {
        gen_mkdir($dir);
    }
    foreach ($used as $name => $f) {
        if (!is_file("$dir/$name")) {
            copy($f, "$dir/$name");
        }
    }
}
