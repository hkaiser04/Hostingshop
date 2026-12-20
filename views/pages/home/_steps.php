<section class="h-section">
  <div class="wrap">
    <h2><?= e(t('home.ben.title')) ?></h2>
    <ol class="h-steps">
      <?php foreach ([['order', 'c-sky'], ['setup', 'c-mint'], ['go', 'c-sun'], ['move', 'c-rose']] as [$k, $c]): ?>
        <li class="<?= e($c) ?>"><h3><?= e(t('home.step.' . $k)) ?></h3><p><?= e(t('home.step.' . $k . '_t')) ?></p></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
