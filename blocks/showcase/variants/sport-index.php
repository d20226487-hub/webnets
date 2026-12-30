<?php
/** A directory without photos: every sport with its icon and its leagues. */
$cards = sx_sport_cards($props, 4); $w = sx_full_rows(count($cards));
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-index']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <ul class="<?= cls('showcase', 'sindex') ?>">
      <?php foreach ($cards as $i => $s): ?>
        <li style="--w: <?= $w[$i] ?>">
          <h3><?= sx_sport_icon($s['id']) ?><?= e($s['name']) ?></h3>
          <?php if ($s['leagues']): ?><ul><?php foreach ($s['leagues'] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
