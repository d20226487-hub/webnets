<?php
/**
 * Brand colours from a screenshot of the brand's site: Vertex AI looks at the image and names the primary, secondary
 * and accent colours (as the job form uses them). For sites that block bots (geo blocks, Cloudflare), a screenshot the
 * user takes is the only way to see them. The screenshot is not stored; the colours go into the project information.
 */

require_once __DIR__ . '/vertex.php';

/** The image types and the largest decoded size accepted (the browser shrinks screenshots before sending them). */
const GEN_COLORS_TYPES = ['image/png', 'image/jpeg', 'image/webp'];
const GEN_COLORS_MAX_BYTES = 4194304;

/**
 * Asks Vertex AI for the brand colours of a screenshot (a data: URL). Returns ['colors' => [role => ['hex' => '#RRGGBB',
 * 'why' => text]], 'model' => the model that answered, 'input' / 'output' => tokens, 'cost' => USD or null without a price].
 */
function gen_colors_detect(int $projectId, string $dataUrl, string $lang = 'ru'): array
{
    if (!preg_match('~^data:(image/(?:png|jpeg|webp));base64,([A-Za-z0-9+/=\s]+)$~', $dataUrl, $m)) {
        throw new InvalidArgumentException('Upload a PNG, JPG or WebP screenshot.');
    }
    $bytes = base64_decode(preg_replace('/\s+/', '', $m[2]), true);
    if ($bytes === false || $bytes === '') {
        throw new InvalidArgumentException('The screenshot could not be read.');
    }
    if (strlen($bytes) > GEN_COLORS_MAX_BYTES) {
        throw new InvalidArgumentException('The screenshot is too large (more than 4 MB).');
    }
    $size = @getimagesizefromstring($bytes);
    if (!$size || !in_array($size['mime'] ?? '', GEN_COLORS_TYPES, true) || $size[0] < 200 || $size[1] < 150) {
        throw new InvalidArgumentException('Upload a screenshot of the site, at least 200 × 150 px.');
    }
    $words = $lang === 'en' ? 'English' : 'Russian';
    $prompt = "This is a screenshot of a brand's website. Pick the three brand colours a designer would use to theme new sites for this brand:\n"
        . "- primary: the main brand or action colour (buttons, links, highlights);\n"
        . "- secondary: a second highlight colour that the site uses next to the primary one;\n"
        . "- accent: the background colour behind the top (hero) section, often the site's dark or light main background.\n"
        . "Take colours that are really on the screenshot, as exact as you can read them. Do not pick pure white or black for primary or secondary unless the brand truly uses them. "
        . "If the site shows no clear second colour, pick the most visible other colour that suits the brand.\n"
        . "For each colour, say in one short sentence in $words where it appears on the screenshot.\n\n"
        . 'Answer with JSON only: {"primary": {"hex": "#RRGGBB", "why": "..."}, "secondary": {"hex": "#RRGGBB", "why": "..."}, "accent": {"hex": "#RRGGBB", "why": "..."}}';
    $r = gen_vertex_many(['one' => ['prompt' => $prompt, 'system' => 'You are a careful brand designer. You read colours from images exactly and answer with JSON only.',
        'json' => true, 'max' => 2048, 'image' => ['mime' => $size['mime'], 'data' => base64_encode($bytes)],
        'meta' => ['project' => $projectId ?: null, 'kind' => 'colors']]])['one'];
    if ($r instanceof Throwable) {
        throw $r;
    }
    $json = trim($r['text']);
    if (preg_match('/```(?:json)?\s*(.*?)```/s', $json, $mm)) {
        $json = $mm[1];
    }
    $a = json_decode($json, true);
    $out = [];
    foreach (['primary', 'secondary', 'accent'] as $role) {
        $hex = strtoupper(trim((string)($a[$role]['hex'] ?? '')));
        if (preg_match('/^#?([0-9A-F]{3})$/', $hex, $s3)) { // #ABC → #AABBCC
            $hex = '#' . $s3[1][0] . $s3[1][0] . $s3[1][1] . $s3[1][1] . $s3[1][2] . $s3[1][2];
        }
        if (preg_match('/^#?([0-9A-F]{6})$/', $hex, $s6)) {
            $out[$role] = ['hex' => '#' . $s6[1], 'why' => mb_substr(trim((string)($a[$role]['why'] ?? '')), 0, 200)];
        }
    }
    if (count($out) < 3) {
        throw new RuntimeException('Vertex AI did not return three colours for this screenshot. Try again, or try a screenshot of the top of the home page.');
    }
    return ['colors' => $out, 'model' => $r['model'], 'input' => $r['input'], 'output' => $r['output'], 'cost' => gen_usage_cost($r['model'], $r['input'], $r['output'])];
}
