<?php
/** Shared prep for footer variants. Defines $legal, $payments, $about, $compliance, $rights, $siteNav. */

$market = sx_ctx('market');
$brand = sx_ctx('brand');
$site = sx_ctx('site');

$payments = array_map('sx_payment_name', sx_brand_payments($brand['id'] ?? null));

$pages = sx_pages();
// Only links to something that exists: the responsible-gambling page when the site has one (without it the panel is
// right below in this footer, so a link to it would only jump a few lines). Terms, privacy and contact link only to
// pages the site has (none of the blueprints has them yet).
// The page is in the footer's own page list anyway (below) unless it is a sub-page, so the link is only added then.
$rgListed = isset($pages['responsible']) && empty($pages['responsible']['paged_of']) && empty($pages['responsible']['item']);
$legal = array_merge($props['links'] ?? [], isset($pages['responsible']) && !$rgListed ? [
    ['label' => t('footer.rg'), 'url' => sx_page_url('responsible')],
] : [], array_values(array_filter(array_map(fn($k) => isset($pages[$k]) ? ['label' => t("footer.$k"), 'url' => sx_page_url($k)] : null, ['terms', 'privacy', 'contact']))));

$about = $props['about'] ?: tm($brand['tagline']);
// compliance inside the footer: panel or cards, per site (seed; pin with "variants": {"compliance": "cards"})
$cv = in_array(sx_ctx('compliance_footer'), ['panel', 'cards'], true) ? sx_ctx('compliance_footer') : sx_pick(['panel', 'cards'], 'compliance-footer');
// the affiliate disclosure, when the site shows it in the footer instead of a strip at the top of the page
$disclose = is_array($props['disclosure'] ?? null) ? sx_block('disclosure', ['variant' => 'line'] + $props['disclosure']) : '';
$compliance = $disclose . '<div id="responsible-gambling">' . sx_block('compliance-bar', ['variant' => $cv, 'show_verify' => !empty($props['show_verify'])]) . '</div>'; // the footer's "responsible gambling" link lands here
$rights = '© ' . e($site['year']) . ' ' . e($site['name']) . '. ' . e(t('footer.rights'));

// Multi-page sites: every page (home included) in the footer, so no page depends on the header menu alone.
$siteNav = [];
if ($pages) {
    SX::$used['_sitenav'] = 1; // CSS for nav states ships only on multi-page sites
}
foreach (array_filter($pages, fn($p) => empty($p['paged_of']) && empty($p['item'])) as $pid => $p) {
    sx_nav_used($pid, $p); // the text pencils offer the label
    $siteNav[] = ['label' => $p['nav'], 'url' => sx_page_url($pid), 'current' => $pid === sx_page_id()];
}
