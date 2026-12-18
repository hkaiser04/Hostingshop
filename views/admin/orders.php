<?php /** @var array $orders @var string $status */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.orders')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <p class="row" style="margin-bottom:16px">
    <?php foreach (['' => 'admin.all', 'pending' => 'status.pending', 'paid' => 'status.paid', 'cancelled' => 'status.cancelled'] as $k => $label): ?>
      <a class="btn small <?= $status === $k ? '' : 'ghost' ?>" href="<?= e(url('admin/orders', $k ? ['status' => $k] : [])) ?>"><?= e(t($label)) ?></a>
    <?php endforeach; ?>
  </p>
  <div class="tablewrap"><table class="table">
    <thead><tr><th><?= e(t('done.order')) ?></th><th><?= e(t('auth.email')) ?></th><th><?= e(t('admin.payment')) ?></th><th><?= e(t('account.status')) ?></th><th class="num"><?= e(t('cart.total')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr><td><a class="mono" href="<?= e(url('admin/orders/' . $o['id'])) ?>"><?= e($o['number']) ?></a><?= $o['kind'] === 'renewal' ? ' <span class="tag">' . e(t('admin.renewal')) . '</span>' : '' ?></td>
      <td><?= e($o['email']) ?></td><td><?= e(t('pay.' . $o['payment_method'])) ?></td><td><?= badge($o['status']) ?></td><td class="num"><?= e(money($o['total'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
