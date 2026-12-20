<section class="h-section">
  <div class="wrap">
    <h2><?= e(t('home.ben.title')) ?></h2>
    <ul class="h-benefits">
      <?php foreach (['auto', 'transfer', 'secure', 'pay'] as $k): ?>
        <li><h3><?= e(t('home.ben.' . $k)) ?></h3><p><?= e(t('home.ben.' . $k . '_t')) ?></p></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
