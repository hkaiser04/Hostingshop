<?php
/** @var array $hosting @var int $pct @var string $h_title @var string $h_sub */
$feat = featured_of($hosting);
?>
<section class="h-section" id="hosting" data-billing-root>
  <div class="wrap">
    <header class="h-head">
      <div>
        <h2><?= e($h_title) ?></h2>
        <p class="h-sub"><?= e($h_sub) ?></p>
      </div>
      <?php if ($pct > 0): ?>
      <div class="h-toggle" role="group" aria-label="<?= e(t('product.billing')) ?>" data-billing-toggle hidden>
        <button type="button" aria-pressed="true" data-billing="monthly"><?= e(t('period.monthly')) ?></button>
        <button type="button" aria-pressed="false" data-billing="yearly"><?= e(t('home.bill.yearly_save', ['pct' => $pct])) ?></button>
      </div>
      <?php endif; ?>
    </header>
    <div class="h-plans">
      <?php foreach ($hosting as $p):
        $pop = $feat && $p['id'] === $feat['id'];
        $y = (float)$p['price_yearly'] > 0 ? (float)$p['price_yearly'] : (float)$p['price_monthly'] * 12;
        $sp = home_specs($p); ?>
        <article class="h-plan<?= $pop ? ' is-popular' : '' ?>">
          <?php if ($pop): ?><span class="h-badge"><?= e(t('list.popular')) ?></span><?php endif; ?>
          <h3><?= e(tr($p['name'])) ?></h3>
          <p class="h-desc"><?= e(tr($p['description'])) ?></p>
          <p class="h-price" data-monthly="<?= e(money($p['price_monthly'])) ?>" data-yearly="<?= e(money($y)) ?>"
             data-unit-monthly="<?= e(t('period.per_month')) ?> · <?= e(t('price.net')) ?>" data-unit-yearly="<?= e(t('period.per_year')) ?> · <?= e(t('price.net')) ?>">
            <b class="amount"><?= e(money($p['price_monthly'])) ?></b> <span class="h-unit"><?= e(t('period.per_month')) ?> · <?= e(t('price.net')) ?></span>
          </p>
          <dl class="h-specs">
            <?php foreach ($sp as [$label, $val]): ?><div><dt><?= e($label) ?></dt><dd><?= e($val) ?></dd></div><?php endforeach; ?>
          </dl>
          <a class="btn<?= $pop ? '' : ' ghost' ?>" href="<?= e(url('shop/hosting/' . $p['slug'])) ?>"><?= e(t('list.configure')) ?></a>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="h-note"><?= e(t('home.ssl_note')) ?></p>
  </div>
</section>
