<?php
/** The main sport's photo on one side, the list of all sports with their leagues on the other. */
$cards = sx_sport_cards($props, 3); $lead = $cards[0] ?? null;
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-split']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <div class="<?= cls('showcase', 'ssplit') ?>">
      <?php if ($lead && $lead['picture'] !== ''): ?>
        <figure class="<?= cls('showcase', 'sfig') ?>">
          <?= sx_sport_img($lead, '(max-width: 900px) 100vw, 560px') ?>
          <figcaption><?= e($lead['name']) ?></figcaption>
        </figure>
      <?php endif; ?>
      <ul class="<?= cls('showcase', 'slist') ?>">
        <?php foreach ($cards as $s): ?>
          <li><?= sx_sport_icon($s['id']) ?><div><h3><?= e($s['name']) ?></h3><?php if ($s['leagues']): ?><p><?= e(implode(', ', $s['leagues'])) ?></p><?php endif; ?></div></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
