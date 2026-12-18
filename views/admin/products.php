<?php /** @var array $groups */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.products')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <?php foreach ($groups as $type => $products): ?>
    <div class="row between" style="margin:24px 0 12px"><h2><?= e(t('nav.' . $type)) ?></h2><a class="btn small" href="<?= e(url('admin/products/new', ['type' => $type])) ?>"><?= e(t('admin.new')) ?></a></div>
    <div class="tablewrap"><table class="table">
      <thead><tr><th><?= e(t('admin.name')) ?></th><th>Slug</th><th class="num"><?= e(t('period.monthly')) ?></th><th class="num"><?= e(t('period.yearly')) ?></th><th><?= e(t('account.status')) ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr><td><?= e(tr($p['name'])) ?></td><td class="mono"><?= e($p['slug']) ?></td><td class="num"><?= e(money($p['price_monthly'])) ?></td><td class="num"><?= e(money($p['price_yearly'])) ?></td>
        <td><?= $p['active'] ? badge('active') : badge('suspended') ?></td><td class="num"><a href="<?= e(url('admin/products/' . $p['id'])) ?>"><?= e(t('admin.edit')) ?></a></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endforeach; ?>
</div>
