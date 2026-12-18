<?php /** @var string $type @var array $products */ ?>
<div class="wrap">
  <div class="page-head">
    <h1><?= e(t('nav.' . $type)) ?></h1>
    <p><?= e(t('list.intro.' . $type)) ?></p>
  </div>
  <div class="plans">
    <?php foreach ($products as $p): $specs = spec_list(\App\Services\Catalog::specs($p)); ?>
      <article class="plan<?= $p['featured'] ? ' featured' : '' ?>">
        <div>
          <h2><?= e(tr($p['name'])) ?><?php if ($p['featured']): ?><span class="tag"><?= e(t('list.popular')) ?></span><?php endif; ?></h2>
          <p class="desc"><?= e(tr($p['description'])) ?></p>
        </div>
        <dl class="specs">
          <?php foreach ($specs as [$label, $val]): ?><div><dt><?= e($label) ?></dt><dd><?= e($val) ?></dd></div><?php endforeach; ?>
        </dl>
        <div class="price">
          <b><?= e(money($p['price_monthly'])) ?></b>
          <small><?= e(t('period.per_month')) ?> · <?= e(t('price.net')) ?></small>
          <a class="btn" href="<?= e(url('shop/' . $type . '/' . $p['slug'])) ?>"><?= e(t('list.configure')) ?></a>
        </div>
      </article>
    <?php endforeach; ?>
    <?php if (!$products): ?><p class="muted"><?= e(t('list.empty')) ?></p><?php endif; ?>
  </div>
</div>
