<?php
/** A sport picker: the chosen sport's photo, leagues and bet types. Works without scripts (radio buttons). */
$cards = sx_sport_cards($props, 6, 5); $id = SX::$ctx['prefix'] . 'sp' . (SX::$used['showcase'] ?? 1);
?>
<section class="<?= cx('showcase', ['showcase', null, 'sport-tabs']) ?>" id="markets">
  <div class="<?= cx('container', ['showcase', 'inner']) ?>">
    <header class="<?= cls('showcase', 'head') ?>">
      <div>
        <?php if ($props['eyebrow']): ?><p class="<?= cls('eyebrow') ?>"><?= e($props['eyebrow']) ?></p><?php endif; ?>
        <h2 class="<?= cls('showcase', 'title') ?>"><?= e($props['title']) ?></h2>
      </div>
    </header>
    <div class="<?= cls('showcase', 'stabs') ?>" role="radiogroup" aria-label="<?= e($props['title']) ?>">
      <?php foreach ($cards as $i => $s): ?>
        <input type="radio" name="<?= e($id) ?>" id="<?= e("$id-$i") ?>"<?= $i ? '' : ' checked' ?>>
        <label for="<?= e("$id-$i") ?>"><?= sx_sport_icon($s['id']) ?><?= e($s['name']) ?></label>
        <div class="<?= cx('card', ['showcase', 'spanel']) ?>">
          <?= sx_sport_img($s, '(max-width: 760px) 100vw, 560px') ?>
          <div>
            <h3><?= e($s['name']) ?></h3>
            <?php if ($s['leagues']): ?><p class="<?= cls('showcase', 'slabel') ?>"><?= e(t('showcase.sports_leagues')) ?></p><ul><?php foreach ($s['leagues'] as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul><?php endif; ?>
            <?php if ($s['bets']): ?><p class="<?= cls('showcase', 'slabel') ?>"><?= e(t('showcase.sports_bets')) ?></p><p><?= e(implode(' · ', $s['bets'])) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="<?= cls('showcase', 'foot') ?>">
      <?php if ($props['note']): ?><p class="<?= cls('showcase', 'note') ?>"><?= sx_icon('info') ?><?= e($props['note']) ?></p><?php endif; ?>
      <?= sx_cta('mid', cx('btn', ['btn', null, 'primary']), true) ?>
    </div>
  </div>
</section>
