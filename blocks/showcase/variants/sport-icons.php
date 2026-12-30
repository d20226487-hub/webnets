<?php
/** Round icons with names, no photos: the lightest design. */
$cards = sx_sport_cards($props, 0, 0);
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-icons']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <ul class="<?= cls('showcase', 'sicons') ?>">
      <?php foreach ($cards as $s): ?>
        <li><a <?= sx_sport_link() ?>><span><?= sx_sport_icon($s['id']) ?></span><?= e($s['name']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
