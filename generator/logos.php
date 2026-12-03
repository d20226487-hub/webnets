<?php
/**
 * Brand logos uploaded in the project information («Логотип бренда»). The browser prepares the image (any of PNG,
 * JPG, WebP or SVG, drawn into a WebP or PNG at most 640 × 160 px, empty transparent edges trimmed); the server checks
 * and stores it in data/logos/. The project's brands then use it on every site instead of the logo made from their
 * initials (generator/brands.php), and each build copies it into the site's img/ folder.
 */

const GEN_LOGO_BYTES = 600000;

function gen_logos_dir(): string
{
    global $GEN_ROOT;
    return "$GEN_ROOT/data/logos";
}

/** The file of a stored logo id («lg» + 16 hex + extension), or null. */
function gen_logo_file(string $id): ?string
{
    if (!preg_match('/^lg[0-9a-f]{16}\.(webp|png)$/', $id)) {
        return null;
    }
    $f = gen_logos_dir() . "/$id";
    return is_file($f) ? $f : null;
}

/** An upload from the project form: a WebP or PNG data URL. Returns ['id', 'w', 'h'], or throws. */
function gen_logo_save(string $dataUrl): array
{
    if (!preg_match('#^data:image/(webp|png);base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
        throw new InvalidArgumentException('The logo is not a prepared WebP or PNG image.');
    }
    $raw = base64_decode($m[2], true);
    if ($raw === false || $raw === '' || strlen($raw) > GEN_LOGO_BYTES) {
        throw new InvalidArgumentException('The logo is too large.');
    }
    $info = @getimagesizefromstring($raw); // checks the image itself
    if (!$info || $info[2] !== ($m[1] === 'webp' ? IMAGETYPE_WEBP : IMAGETYPE_PNG)) {
        throw new InvalidArgumentException('The logo is not a readable image.');
    }
    [$w, $h] = $info;
    if ($w < 16 || $h < 16 || $w > 1280 || $h > 640) {
        throw new InvalidArgumentException('The logo must be between 16 and 1280 px wide and 16 and 640 px high.');
    }
    gen_mkdir(gen_logos_dir());
    $id = 'lg' . substr(sha1($raw), 0, 16) . '.' . $m[1];
    $f = gen_logos_dir() . "/$id";
    if (!is_file($f)) {
        file_put_contents("$f." . getmypid() . '.tmp', $raw);
        rename("$f." . getmypid() . '.tmp', $f);
    }
    return ['id' => $id, 'w' => $w, 'h' => $h];
}

/** The project's logo of a job ("u<job>-…" brands): ['id', 'w', 'h'], or null when the project has none. */
function gen_job_logo(int $jobId): ?array
{
    $q = gen_db()->prepare('SELECT p.info FROM projects p JOIN jobs j ON j.project_id = p.id WHERE j.id = ?');
    $q->execute([$jobId]);
    $logo = (json_decode((string)$q->fetchColumn(), true) ?: [])['logo'] ?? null;
    return is_array($logo) && !empty($logo['id']) && gen_logo_file((string)$logo['id']) ? $logo : null;
}

/** Copies the logos a site's brands use into its img/ folder (old ones removed). $brandIds: the job's brands. */
function gen_logos_copy(string $siteId, array $brandIds): void
{
    global $GEN_ROOT;
    $dir = "$GEN_ROOT/dist/generated/$siteId/img";
    foreach (glob("$dir/lg*") ?: [] as $old) {
        @unlink($old);
    }
    $ops = sx_brand_data($GEN_ROOT, 'operators.json');
    foreach ($brandIds as $id) {
        $img = $ops[$id]['logo_image'] ?? null;
        if (is_string($img) && ($f = gen_logo_file(basename($img)))) {
            gen_mkdir($dir);
            copy($f, "$dir/" . basename($f));
        }
    }
}
