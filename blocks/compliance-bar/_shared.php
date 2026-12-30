<?php
/** Resolves market compliance copy for the current locale. Defines $c (array of strings/null). */

$market = sx_ctx('market');
$brand = sx_ctx('brand');
$m = $market['compliance'];

$regulator = $props['regulator'] ?: sx_licence_regulator();
// sites that list several operators say only that they list licensed ones (no one licence): casinos, betting sites or both,
// by the site's product, else by what the market allows
$listedProduct = sx_ctx('product') ?: (!empty($market['verticals']['sports']) ? (!empty($market['verticals']['casino']) ? 'both' : 'sports') : 'casino');
$listed = ['sports' => '@sports', 'both' => '@both'][$listedProduct] ?? '';
$licLine = tm($m['license_line']);
if (is_string($licLine) && (($props['regulator'] ?? '') !== '' || (sx_ctx('licence')['regulator'] ?? '') !== '')) {
    // the market's line is worded for its own regulator («licensed by the …»); a name given in the project («Anjouan») takes no article
    $licLine = strtr($licLine, ['by the {regulator}' => 'by {regulator}', 'pela {regulator}' => 'por {regulator}', 'pelo {regulator}' => 'por {regulator}', 'por la {regulator}' => 'por {regulator}', 'por el {regulator}' => 'por {regulator}']);
}
$taglines = tm($m['taglines']) ?: [];
// the panel's heading is "Play responsibly": a tagline saying the same is left out, and one that starts with it keeps only the rest
$norm = fn(string $s) => trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($s)));
$head = $norm(t('compliance.title'));
$taglines = array_values(array_filter(array_map(function ($tg) use ($norm, $head) {
    if (!is_string($tg) || $norm($tg) === $head) {
        return null;
    }
    if ($head !== '' && preg_match('/^[^.!?]*[.!?]\s+(.+)$/us', $tg, $rest) && $norm(preg_replace('/[.!?].*$/us', '', $tg)) === $head) {
        return $rest[1];
    }
    return $tg;
}, $taglines)));

$c = [
    'age' => $market['min_age'] . '+',
    'age_notice' => tm($m['age_notice']),
    'license' => !empty($brand['publisher'])
        ? t('casinos.licence_line' . $listed)
        : sx_fill((string)$licLine, [
            'regulator' => $regulator,
            'license_no' => $props['license_no'] ?: ($brand['license_no'] ?? '—'),
        ]),
    'tagline' => $taglines ? sx_pick($taglines, 'tagline') : null,
    'self_exclusion' => $m['self_exclusion'] ? tm($m['self_exclusion']) : null,
    'helpline' => $m['helpline'] ? tm($m['helpline']) : null,
    'verify' => !empty($props['show_verify']) ? $m['_verify'] : null,
];
