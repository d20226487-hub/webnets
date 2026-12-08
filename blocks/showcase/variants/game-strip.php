<?php
/** Horizontal strip of game or live-table tiles with CSS art, or real slots with their thumbnails (props "library",
 *  from the generator's slot library: the section is then worded for slots). Casino markets only. */
if (!empty($props['library'])) {
    $props['eyebrow'] = t('showcase.slots_eyebrow');
    $props['title'] = t('showcase.slots_title');
    $props['note'] = t('showcase.slots_note');
}
?>
<section class="<?= cx('showcase', ['showcase', null, 'games']) ?>" id="games">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <?php
    $cols = (int)($props['cols'] ?? 0); // library slots: tiles per row of the stacked grid on wide screens, so every row is full
    $layout = in_array($props['layout'] ?? '', ['stack', 'swipe'], true) ? $props['layout'] : ''; // a grid or a slider of its own, whatever the site's rows of cards do
    // a slot's picture links to the product: the site's brand link (the address of its main button)
    $go = !empty(SX::$ctx['cta_brand']) ? (sx_casino(SX::$ctx['cta_brand'])['link'] ?? '#go') : (SX::$ctx['links']['go'] ?? '#go');
    $goAttr = preg_match('#^https?://#', (string)$go) === 1 ? ' rel="noopener" target="_blank"' : ''; // another site: a new tab
    ?>
    <ul class="<?= cls('showcase', 'strip') ?> <?= cls('swipe') ?>"<?= $layout ? ' data-layout="' . $layout . '"' : '' ?><?= $cols ? ' data-cols style="--cols: ' . $cols . '; --cols-t: ' . ($cols === 6 ? 3 : $cols) . '"' : '' ?>>
      <?php foreach ($props['tiles'] as $i => $g): $c = $g['colors'] ?? ['#444', '#111']; ?>
        <li class="<?= cls('showcase', 'game') ?>">
          <?php if (!empty($g['image'])): ?>
          <a class="<?= cls('showcase', 'cover') ?>" data-art="img" href="<?= sx_url($go) ?>" data-cta="slots"<?= $goAttr ?>><img src="<?= e($g['image']) ?>" alt="<?= e($g['name']) ?>" width="360" height="250" loading="lazy" decoding="async"></a>
          <?php else: ?>
          <span class="<?= cls('showcase', 'cover') ?>" style="--g1: <?= e($c[0]) ?>; --g2: <?= e($c[1]) ?>" data-motif="<?= e($g['motif'] ?? 'rings') ?>" aria-hidden="true">
            <?php if (!empty($g['tag'])): ?><span class="<?= cls('showcase', 'tag') ?>"><?= e($g['tag']) ?></span><?php endif; ?>
          </span>
          <?php endif; ?>
          <span class="<?= cls('showcase', 'gname') ?>"><?= e($g['name']) ?></span>
          <span class="<?= cls('showcase', 'gmeta') ?>"><?= e($g['studio'] ?? '') ?><?= !empty($g['meta']) ? ' · ' . e($g['meta']) : '' ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="<?= cls('showcase', 'foot') ?>">
      <p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
