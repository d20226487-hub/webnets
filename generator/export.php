<?php
/**
 * Site downloads: a built site as a zip, ready to upload to a host: every page (and language version), its images and
 * logos, and its fonts. The generator's own tools are left out: the review script, the «Mobile view» and «Developer
 * skeleton» buttons with their data, the block markers (data-sxdev), the job page's thumbnail and the AI brief.
 *
 * Domain: the pages are built for a placeholder address (https://<site id>.example). With the site's domain (saved on
 * the site, sites.domain) the canonical links, language alternates and schema URLs point to it; without one, canonical
 * and alternate links are left out and schema URLs are written from the site's root ("/page.html").
 * With a domain, file addresses are absolute too (https://<domain>/img/…, /favicon.svg, /fonts/…, the schema's images),
 * so the pages work from any address and copies of them still load their pictures; links between pages stay relative.
 * Fonts: the Google Fonts stylesheet and its .woff2 files go into fonts/ (kept in data/fonts/ for the next download),
 * so the site makes no request to Google. When Google cannot be reached the page keeps its Google Fonts link.
 */

require_once __DIR__ . '/briefs.php'; // gen_zip(), gen_attachment()

/** A domain as typed ("https://www.Example.com/path") as a bare host ("www.example.com"); '' for empty, null if it is not one. */
function gen_domain_clean(?string $in): ?string
{
    $d = strtolower(trim((string)$in));
    if ($d === '') {
        return '';
    }
    $d = preg_replace('#^[a-z]+://#', '', $d);
    $d = rtrim(explode('/', $d, 2)[0], '.');
    if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $d)) {
        $d = idn_to_ascii($d) ?: $d;
    }
    return preg_match('/^(?=.{3,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9-]{2,63}$/', $d) ? $d : null;
}

/** The fonts of a Google Fonts stylesheet URL: [css with local urls, [file name => bytes]], or null when Google cannot be reached. */
function gen_export_font_pack(string $url): ?array
{
    global $GEN_ROOT;
    $dir = "$GEN_ROOT/data/fonts";
    $key = substr(md5($url), 0, 12);
    $cssFile = "$dir/$key.css";
    $get = function (string $u): ?string {
        $ch = curl_init($u);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36']); // woff2 for current browsers
        $body = curl_exec($ch);
        $ok = curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
        curl_close($ch);
        return $ok && is_string($body) && $body !== '' ? $body : null;
    };
    if (!is_file($cssFile)) {
        $css = $get($url);
        if ($css === null || !str_contains($css, '@font-face')) {
            return null;
        }
        gen_mkdir($dir);
        file_put_contents($cssFile, $css);
    }
    $css = (string)file_get_contents($cssFile);
    $files = [];
    $out = preg_replace_callback('#url\((https://fonts\.gstatic\.com/[^)]+)\)#', function ($m) use (&$files, $dir, $get) {
        $name = preg_replace('/[^a-z0-9._-]+/i', '-', trim(parse_url($m[1], PHP_URL_PATH), '/'));
        $name = preg_replace('/^s-/', '', $name);
        $local = "$dir/$name";
        if (!is_file($local)) {
            $bytes = $get($m[1]);
            if ($bytes === null) {
                throw new RuntimeException('font');
            }
            file_put_contents($local, $bytes);
        }
        $files[$name] = (string)file_get_contents($local);
        return "url($name)";
    }, $css);
    return [$out, $files];
}

/**
 * One page made ready for its host. $depth: folders below the site root (language versions: 1), for relative paths.
 * $fonts: Google Fonts URL => local stylesheet path from the site root (filled as fonts are packed).
 */
function gen_export_page(string $html, string $siteId, string $domain, int $depth, array &$fonts, array &$files, bool $ogImage = true, string $dir = ''): string
{
    // the generator's review tools: everything from the review script to the end of the body
    $cut = strpos($html, '<script>(function(){if(location.hash)return;var top=');
    if ($cut === false) {
        $cut = strpos($html, '<style>#sx-devtoggle');
    }
    if ($cut !== false) {
        $html = substr($html, 0, $cut) . "</body>\n</html>\n";
    }
    $html = preg_replace('/<script type="application\/json" id="sx-devdata">.*?<\/script>/s', '', $html);
    $html = preg_replace('/ data-sxdev="\d+"/', '', $html);

    $placeholder = "https://$siteId.example";
    if ($domain === '' || !$ogImage) { // sharing previews need full addresses: no page or picture address without a domain, no picture without one taken
        $html = preg_replace('/<meta\b[^>]*\b(?:property="og:image"|name="twitter:image")[^>]*>\s*/', '', $html);
        $html = preg_replace('/(<meta\b[^>]*\bname="twitter:card"[^>]*\bcontent=")summary_large_image(?=")|(<meta\b[^>]*\bcontent=")summary_large_image("[^>]*\bname="twitter:card")/', '$1$2summary$3', $html);
    }
    if ($domain === '') {
        $html = preg_replace('/<meta\b[^>]*\bproperty="og:url"[^>]*>\s*/', '', $html);
    }
    if ($domain !== '') {
        $html = str_replace([$placeholder, str_replace('/', '\/', $placeholder)], ["https://$domain", str_replace('/', '\/', "https://$domain")], $html);
    } else { // no address yet: no canonical or alternate links to a placeholder; schema URLs from the site's root
        $html = preg_replace('/<link\b[^>]*\brel="(?:canonical|alternate)"[^>]*>\s*/', '', $html);
        $html = str_replace(["$placeholder\"", str_replace('/', '\/', $placeholder) . '"'], ['/"', '\/"'], $html); // the home page's own address
        $html = str_replace([$placeholder, str_replace('/', '\/', $placeholder)], ['', ''], $html);
    }

    // fonts: the Google Fonts stylesheet becomes fonts/<name>.css with its files next to it
    $up = $domain !== '' ? "https://$domain/" : str_repeat('../', $depth);
    $html = preg_replace_callback('/<link\b[^>]*\bhref="(https:\/\/fonts\.googleapis\.com\/css2?\?[^"]+)"[^>]*>/', function ($m) use (&$fonts, &$files, $up) {
        $url = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5);
        if (!array_key_exists($url, $fonts)) {
            try {
                $pack = gen_export_font_pack($url);
            } catch (Throwable $e) {
                $pack = null;
            }
            $fonts[$url] = null;
            if ($pack) {
                $path = 'fonts/' . substr(md5($url), 0, 8) . '.css';
                $files[$path] = $pack[0];
                foreach ($pack[1] as $name => $bytes) {
                    $files["fonts/$name"] = $bytes;
                }
                $fonts[$url] = $path;
            }
        }
        return $fonts[$url] === null ? $m[0] : '<link rel="stylesheet" href="' . $up . $fonts[$url] . '">';
    }, $html);
    if (array_filter($fonts)) { // packed: the page no longer talks to Google, so no early connections to it
        $html = preg_replace('/<link\b[^>]*\bhref="https:\/\/fonts\.(?:googleapis|gstatic)\.com"[^>]*>\s*/', '', $html);
    }
    return $domain !== '' ? gen_export_absolute($html, "https://$domain", $dir) : $html;
}

/** A site file's address on its domain: "img/a.webp" from the page folder "en" => "https://host/img/a.webp"; null for pages and other addresses. */
function gen_export_file_url(string $u, string $base, string $dir): ?string
{
    if ($u === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#|/)~i', $u) || !preg_match('~^[^?#]+\.(?:webp|avif|png|jpe?g|gif|svg|ico|css|js|woff2?|mp4|webm|json|webmanifest|xml|txt)(?:[?#]|$)~i', $u)) {
        return null;
    }
    $parts = $dir === '' ? [] : explode('/', $dir);
    foreach (explode('/', $u) as $seg) {
        if ($seg === '..') {
            array_pop($parts);
        } elseif ($seg !== '.' && $seg !== '') {
            $parts[] = $seg;
        }
    }
    return "$base/" . implode('/', $parts);
}

/** Every file address in a page made absolute: src, href (not pages), srcset, poster, inline url() and the schema's "image"/"logo". */
function gen_export_absolute(string $html, string $base, string $dir): string
{
    $one = fn($u) => gen_export_file_url($u, $base, $dir) ?? $u;
    $html = preg_replace_callback('/(\s(?:src|href|poster|data-src)=")([^"]*)(")/', fn($m) => $m[1] . $one($m[2]) . $m[3], $html);
    $html = preg_replace_callback('/(\s(?:srcset|imagesrcset|data-srcset)=")([^"]*)(")/', fn($m) => $m[1]
        . implode(', ', array_map(function ($c) use ($one) {
            $c = trim($c);
            $sp = strcspn($c, " \t");
            return $one(substr($c, 0, $sp)) . substr($c, $sp);
        }, explode(',', $m[2]))) . $m[3], $html);
    $html = preg_replace_callback('/url\(([\'"]?)([^)\'"]+)\1\)/', fn($m) => 'url(' . $m[1] . $one($m[2]) . $m[1] . ')', $html);
    return preg_replace_callback('/("(?:image|logo|contentUrl|thumbnailUrl)":")([^"]*)(")/', fn($m) => $m[1]
        . (str_contains($m[2], '\/') ? str_replace('/', '\/', $one(str_replace('\/', '/', $m[2]))) : $one($m[2])) . $m[3], $html);
}

/** A site's files for its zip: [path inside the site => bytes]. */
function gen_export_files(string $siteId, string $domain): array
{
    global $GEN_ROOT;
    $root = "$GEN_ROOT/dist/generated/$siteId";
    if (!is_file("$root/index.html")) {
        throw new RuntimeException("Site $siteId is not built.");
    }
    $files = [];
    $fonts = [];
    $ogImage = is_file("$root/_thumb.png"); // the site's first screen, taken by the job's checks: the sharing picture
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    $list = [];
    $urls = [];
    foreach ($it as $f) {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
        $base = basename($rel);
        if ($base[0] === '_' || $base[0] === '.' || preg_match('/(^|-)ai-brief\.txt$/', $base)) {
            continue; // the job page's thumbnail, check pages, the AI brief
        }
        $list[] = $rel;
    }
    sort($list);
    foreach ($list as $rel) {
        $bytes = (string)file_get_contents("$root/$rel");
        if (str_ends_with($rel, '.html')) {
            $bytes = gen_export_page($bytes, $siteId, $domain, substr_count($rel, '/'), $fonts, $files, $ogImage, str_contains($rel, '/') ? dirname($rel) : '');
            if (preg_match('/<link\b[^>]*\brel="canonical"[^>]*>/', $bytes, $m) && preg_match('/\bhref="([^"]+)"/', $m[0], $h)) {
                $urls[] = html_entity_decode($h[1], ENT_QUOTES | ENT_HTML5);
            }
        }
        $files[$rel] = $bytes;
    }
    if ($ogImage) {
        $files['og-image.png'] = (string)file_get_contents("$root/_thumb.png");
    }
    // robots.txt and, with a domain, sitemap.xml (every page and language version by its canonical address)
    $files['robots.txt'] = "User-agent: *\nAllow: /\n" . ($domain !== '' ? "\nSitemap: https://$domain/sitemap.xml\n" : '');
    if ($domain !== '' && $urls) {
        $today = date('Y-m-d');
        $files['sitemap.xml'] = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
            . implode('', array_map(fn($u) => '  <url><loc>' . htmlspecialchars($u, ENT_XML1) . "</loc><lastmod>$today</lastmod></url>\n", array_values(array_unique($urls)))) . "</urlset>\n";
    }
    ksort($files);
    return $files;
}

/** Built sites of a job (or the given ones) with their saved domains: [['id', 'type', 'domain'], …]. */
function gen_export_sites(PDO $db, int $jobId, array $ids = []): array
{
    $rows = $db->query("SELECT id, type, domain FROM sites WHERE job_id = $jobId AND status = 'built' ORDER BY type, n")->fetchAll();
    return $ids ? array_values(array_filter($rows, fn($r) => in_array($r['id'], $ids, true))) : $rows;
}

/** Sends one site as <site or domain>.zip (unzips into a folder of that name). */
function gen_send_site_zip(PDO $db, string $siteId): void
{
    $q = $db->prepare("SELECT id, domain FROM sites WHERE id = ? AND status = 'built'");
    $q->execute([$siteId]);
    $row = $q->fetch();
    if (!$row) {
        gen_json(['error' => 'No such built site.'], 404);
        return;
    }
    $domain = (string)($row['domain'] ?? '');
    $stem = $domain !== '' ? $domain : $siteId;
    $zip = [];
    foreach (gen_export_files($siteId, $domain) as $p => $b) {
        $zip["$stem/$p"] = $b;
    }
    header('Content-Type: application/zip');
    gen_attachment("$stem.zip");
    echo gen_zip($zip);
}

/** Sends a job's sites (all built, or ?sites=a,b) as one zip: a folder per site, inside a folder per type when there are several. */
function gen_send_job_zip(PDO $db, int $jobId, array $ids): void
{
    $sites = gen_export_sites($db, $jobId, $ids);
    if (!$sites) {
        gen_json(['error' => 'No built sites to download.'], 404);
        return;
    }
    $name = (string)$db->query("SELECT name FROM jobs WHERE id = $jobId")->fetchColumn();
    $stem = 'sites-' . $jobId . '-' . (trim(preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_strtolower($name)), '-') ?: 'job');
    $types = count(array_unique(array_column($sites, 'type'))) > 1;
    set_time_limit(600);
    ini_set('memory_limit', '1536M'); // the zip is put together in memory (about 1.5 MB a site)
    $zip = [];
    foreach ($sites as $s) {
        $domain = (string)($s['domain'] ?? '');
        $folder = $stem . '/' . ($types ? $s['type'] . '/' : '') . ($domain !== '' ? $domain : $s['id']);
        foreach (gen_export_files($s['id'], $domain) as $p => $b) {
            $zip["$folder/$p"] = $b;
        }
    }
    header('Content-Type: application/zip');
    gen_attachment("$stem.zip");
    echo gen_zip($zip);
}
