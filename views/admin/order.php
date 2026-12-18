<?php /** @var array $order @var array $items @var array $customer */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('done.order')) ?> <span class="mono"><?= e($order['number']) ?></span></h1><p><?= badge($order['status']) ?> · <?= e($customer['email']) ?> · <?= e(t('pay.' . $order['payment_method'])) ?><?php if ($order['payment_ref']): ?> · <span class="mono"><?= e($order['payment_ref']) ?></span><?php endif; ?></p></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="tablewrap"><table class="table">
    <thead><tr><th><?= e(t('cart.item')) ?></th><th><?= e(t('cart.billing')) ?></th><th><?= e(t('account.service')) ?></th><th class="num"><?= e(t('cart.price')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
      <tr><td><?= e(item_title($i)) ?></td><td><?= e(period_label($i['period'], (int)$i['years'], $i['type'])) ?></td><td><?= $i['service_id'] ? '#' . (int)$i['service_id'] : '–' ?></td><td class="num"><?= e(money($i['unit_net'] + $i['setup_net'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="totals">
    <div><span><?= e(t('cart.subtotal')) ?></span><span><?= e(money($order['subtotal'])) ?></span></div>
    <div><span><?= e(t('cart.vat', ['rate' => rtrim(rtrim(number_format((float)$order['vat_rate'], 2, '.', ''), '0'), '.')])) ?></span><span><?= e(money($order['vat_amount'])) ?></span></div>
    <div class="grand"><span><?= e(t('cart.total')) ?></span><span><?= e(money($order['total'])) ?></span></div>
  </div>
  <div class="row" style="margin-top:24px">
    <?php if ($order['status'] === 'pending'): ?>
      <form method="post" action="<?= e(url('admin/orders/' . $order['id'] . '/paid')) ?>"><?= csrf_field() ?><button class="btn" type="submit"><?= e(t('admin.mark_paid')) ?></button></form>
      <form method="post" action="<?= e(url('admin/orders/' . $order['id'] . '/cancel')) ?>"><?= csrf_field() ?><button class="btn danger" type="submit"><?= e(t('admin.cancel')) ?></button></form>
    <?php endif; ?>
    <a class="btn ghost" target="_blank" rel="noopener" href="<?= e(url('account/invoice/' . $order['id'])) ?>"><?= e(t('account.invoice')) ?></a>
  </div>
</div>
