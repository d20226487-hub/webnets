<?php
/** A row of cards to scroll sideways: the photo, the sport and its leagues as a list. */
$cards = sx_sport_cards($props, 3); $w = sx_full_rows(count($cards));
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-rail']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <ul class="<?= cls('showcase', 'srail') ?> <?= cls('swipe') ?>">
      <?php foreach ($cards as $i => $s): ?>
        <li class="<?= cx('card', ['showcase', 'scard']) ?>" style="--w: <?= $w[$i] ?>">
          <a class="<?= cls('showcase', 'sphoto') ?>" <?= sx_sport_link() ?>><?= sx_sport_img($s) ?></a>
          <div class="<?= cls('showcase', 'sbody') ?>">
            <h3><?= e($s['name']) ?></h3>
            <?php if ($s['leagues']): ?><ul><?php foreach ($s['leagues'] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
