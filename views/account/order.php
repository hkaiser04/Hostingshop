<?php /** @var array $order @var array $items @var array $methods */
$inv = (array)\App\Core\Config::get('payment.invoice', []);
?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('done.order')) ?> <span class="mono"><?= e($order['number']) ?></span></h1><p><?= badge($order['status']) ?></p></div>
  <?php require __DIR__ . '/_nav.php'; ?>

  <div class="tablewrap">
    <table class="table">
      <thead><tr><th><?= e(t('cart.item')) ?></th><th><?= e(t('cart.billing')) ?></th><th class="num"><?= e(t('cart.price')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($items as $i): ?>
        <tr><td><?= e(item_title($i)) ?></td><td><?= e(period_label($i['period'], (int)$i['years'], $i['type'])) ?></td><td class="num"><?= e(money($i['unit_net'] + $i['setup_net'])) ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="totals">
    <div><span><?= e(t('cart.subtotal')) ?></span><span><?= e(money($order['subtotal'])) ?></span></div>
    <div><span><?= e(t('cart.vat', ['rate' => rtrim(rtrim(number_format((float)$order['vat_rate'], 2, '.', ''), '0'), '.')])) ?></span><span><?= e(money($order['vat_amount'])) ?></span></div>
    <div class="grand"><span><?= e(t('cart.total')) ?></span><span><?= e(money($order['total'])) ?></span></div>
  </div>

  <div class="row" style="margin-top:24px">
    <a class="btn ghost" href="<?= e(url('account/invoice/' . $order['id'])) ?>" target="_blank" rel="noopener"><?= e(t('account.invoice')) ?></a>
  </div>

  <?php if ($order['status'] === 'pending'): ?>
    <section class="box stack" style="margin-top:24px;max-width:620px">
      <h2><?= e(t('account.pay_now')) ?></h2>
      <form method="post" action="<?= e(url('account/orders/' . $order['id'] . '/pay')) ?>" class="stack">
        <?= csrf_field() ?>
        <fieldset class="choice" style="border:0;padding:0;margin:0">
          <legend class="sr"><?= e(t('checkout.payment')) ?></legend>
          <?php foreach ($methods as $m): ?>
            <label><input type="radio" name="method" value="<?= e($m) ?>" <?= $m === $order['payment_method'] ? 'checked' : '' ?>><span><?= e(t('pay.' . $m)) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
        <button class="btn" type="submit"><?= e(t('account.continue_pay')) ?></button>
      </form>
      <?php if (in_array('invoice', $methods, true)): ?>
        <dl class="kv">
          <dt><?= e(t('pay.holder')) ?></dt><dd><?= e($inv['holder'] ?? '') ?></dd>
          <dt>IBAN</dt><dd class="mono"><?= e($inv['iban'] ?? '') ?></dd>
          <dt>BIC</dt><dd class="mono"><?= e($inv['bic'] ?? '') ?></dd>
          <dt><?= e(t('pay.reference')) ?></dt><dd class="mono"><?= e($order['number']) ?></dd>
        </dl>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
