<?php /** @var array $orders */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('account.orders')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <?php if (!$orders): ?><p class="muted"><?= e(t('account.no_orders')) ?></p><?php else: ?>
  <div class="tablewrap">
    <table class="table">
      <thead><tr><th><?= e(t('done.order')) ?></th><th><?= e(t('account.date')) ?></th><th><?= e(t('account.status')) ?></th><th class="num"><?= e(t('cart.total')) ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td class="mono"><?= e($o['number']) ?></td>
          <td><?= e(date(lang() === 'de' ? 'd.m.Y' : 'Y-m-d', strtotime($o['created_at'] . ' UTC'))) ?></td>
          <td><?= badge($o['status']) ?></td>
          <td class="num"><?= e(money($o['total'])) ?></td>
          <td class="num"><a href="<?= e(url('account/orders/' . $o['id'])) ?>"><?= e(t('account.details')) ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
