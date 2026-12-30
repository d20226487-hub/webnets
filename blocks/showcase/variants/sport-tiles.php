<?php
/** Photo tiles that fill every row, the sport's name and leagues over the picture. */
$cards = sx_sport_cards($props, 2); $w = sx_full_rows(count($cards));
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-tiles']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <ul class="<?= cls('showcase', 'sgrid') ?>">
      <?php foreach ($cards as $i => $s): ?>
        <li style="--w: <?= $w[$i] ?>">
          <a class="<?= cls('showcase', 'stile') ?>" <?= sx_sport_link() ?>>
            <?= sx_sport_img($s, $w[$i] > 4 ? '(max-width: 760px) 100vw, 600px' : '') ?>
            <span class="<?= cls('showcase', 'sname') ?>"><?= sx_sport_icon($s['id']) ?><?= e($s['name']) ?></span>
            <?php if ($s['leagues']): ?><span class="<?= cls('showcase', 'sleagues') ?>"><?= e(implode(' · ', $s['leagues'])) ?></span><?php endif; ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
