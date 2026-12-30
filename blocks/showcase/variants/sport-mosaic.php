<?php
/** One large photo with leagues, two smaller ones beside it, the other sports as a row of names with icons. */
$cards = sx_sport_cards($props, 5); $rest = array_slice($cards, 3);
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-mosaic']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <div class="<?= cls('showcase', 'smosaic') ?>" data-n="<?= min(3, count($cards)) ?>">
      <?php foreach (array_slice($cards, 0, 3) as $i => $s): ?>
        <a class="<?= cls('showcase', 'stile') ?>" <?= sx_sport_link() ?>>
          <?= sx_sport_img($s, $i ? '' : '(max-width: 760px) 100vw, 760px') ?>
          <span class="<?= cls('showcase', 'sname') ?>"><?= sx_sport_icon($s['id']) ?><?= e($s['name']) ?></span>
          <?php if ($s['leagues']): ?>
            <?php if ($i === 0): ?><span class="<?= cls('showcase', 'schips') ?>"><?php foreach ($s['leagues'] as $l): ?><span><?= e($l) ?></span><?php endforeach; ?></span>
            <?php else: ?><span class="<?= cls('showcase', 'sleagues') ?>"><?= e(implode(' · ', array_slice($s['leagues'], 0, 2))) ?></span><?php endif; ?>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
    <?php if ($rest): ?>
      <ul class="<?= cls('showcase', 'smore') ?>">
        <?php foreach ($rest as $s): ?><li><a <?= sx_sport_link() ?>><?= sx_sport_icon($s['id']) ?><?= e($s['name']) ?></a></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
