<?php
/** One line per sport: a small photo, the name, the leagues and the bet types. */
$cards = sx_sport_cards($props, 4, 3);
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-rows']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <ul class="<?= cls('showcase', 'srows') ?>">
      <?php foreach ($cards as $s): ?>
        <li>
          <span class="<?= cls('showcase', 'sthumb') ?>"><?= sx_sport_img($s) ?></span>
          <h3><?= e($s['name']) ?></h3>
          <p><?php if ($s['leagues']): ?><span class="<?= cls('showcase', 'slabel') ?>"><?= e(t('showcase.sports_leagues')) ?></span><?= e(implode(', ', $s['leagues'])) ?><?php endif; ?></p>
          <p><?php if ($s['bets']): ?><span class="<?= cls('showcase', 'slabel') ?>"><?= e(t('showcase.sports_bets')) ?></span><?= e(implode(', ', $s['bets'])) ?><?php endif; ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
