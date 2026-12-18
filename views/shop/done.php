<?php /** @var array $order @var array $items */
$paid = $order['status'] === 'paid';
$inv = (array)\App\Core\Config::get('payment.invoice', []);
?>
<div class="wrap">
  <div class="page-head">
    <h1><?= e($paid ? t('done.paid') : t('done.received')) ?></h1>
    <p><?= e(t('done.order')) ?> <span class="mono"><?= e($order['number']) ?></span> · <?= badge($order['status']) ?></p>
  </div>
  <div class="box stack" style="margin-top:24px;max-width:680px">
    <?php if ($paid): ?>
      <p><?= e(t('done.paid_text')) ?></p>
    <?php elseif ($order['payment_method'] === 'invoice'): ?>
      <p><?= e(t('done.invoice_text', ['days' => $inv['days'] ?? 14])) ?></p>
      <dl class="kv">
        <dt><?= e(t('pay.holder')) ?></dt><dd><?= e($inv['holder'] ?? '') ?></dd>
        <dt>IBAN</dt><dd class="mono"><?= e($inv['iban'] ?? '') ?></dd>
        <dt>BIC</dt><dd class="mono"><?= e($inv['bic'] ?? '') ?></dd>
        <dt><?= e(t('pay.reference')) ?></dt><dd class="mono"><?= e($order['number']) ?></dd>
        <dt><?= e(t('cart.total')) ?></dt><dd><b><?= e(money($order['total'])) ?></b></dd>
      </dl>
    <?php else: ?>
      <p><?= e(t('done.processing')) ?></p>
    <?php endif; ?>
    <div class="row">
      <a class="btn" href="<?= e(url('account')) ?>"><?= e(t('done.to_account')) ?></a>
      <a class="btn ghost" href="<?= e(url('account/invoice/' . $order['id'])) ?>" target="_blank" rel="noopener"><?= e(t('account.invoice')) ?></a>
    </div>
  </div>
</div>
