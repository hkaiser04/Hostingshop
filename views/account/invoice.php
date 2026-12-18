<?php
/** Standalone printable invoice. Variables: $o (order) $items $b (billing snapshot) */
use App\Core\Config;

$co = (array)Config::get('company', []);
$inv = (array)Config::get('payment.invoice', []);
$date = $o['paid_at'] ?: $o['created_at'];
$fmtDate = static fn(string $d) => date(lang() === 'de' ? 'd.m.Y' : 'Y-m-d', strtotime($d . ' UTC'));
$countries = \App\Core\Countries::list();
?><!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(t('account.invoice')) ?> <?= e($o['number']) ?></title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="invoice">
<div class="sheet">
  <p class="noprint" style="text-align:right"><button class="btn small" type="button" data-print><?= e(t('invoice.print')) ?></button></p>
  <div class="top">
    <div>
      <h1><?= e(t('account.invoice')) ?></h1>
      <p><?= e(t('done.order')) ?>: <b class="mono"><?= e($o['number']) ?></b><br><?= e(t('account.date')) ?>: <?= e($fmtDate($date)) ?><br><?= e(t('account.status')) ?>: <?= e(t('status.' . $o['status'])) ?></p>
    </div>
    <div style="text-align:right">
      <b><?= e($co['name'] ?? '') ?></b><br><?= e($co['street'] ?? '') ?><br><?= e(trim(($co['zip'] ?? '') . ' ' . ($co['city'] ?? ''))) ?><br>
      <?= e(t('auth.vat_id')) ?>: <?= e($co['vat_id'] ?? '') ?>
    </div>
  </div>

  <p style="margin-bottom:28px">
    <?php if (!empty($b['company'])): ?><b><?= e($b['company']) ?></b><br><?php endif; ?>
    <?= e($b['name'] ?? '') ?><br><?= e($b['street'] ?? '') ?><br><?= e(trim(($b['zip'] ?? '') . ' ' . ($b['city'] ?? ''))) ?><br><?= e($countries[$b['country'] ?? ''] ?? '') ?>
    <?php if (!empty($b['vat_id'])): ?><br><?= e(t('auth.vat_id')) ?>: <?= e($b['vat_id']) ?><?php endif; ?>
  </p>

  <table class="table">
    <thead><tr><th><?= e(t('cart.item')) ?></th><th><?= e(t('cart.billing')) ?></th><th class="num"><?= e(t('cart.price')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
      <tr>
        <td><?= e(item_title($i)) ?><?php if ((float)$i['setup_net'] > 0): ?><br><span class="muted"><?= e(t('cart.setup')) ?></span><?php endif; ?></td>
        <td><?= e(period_label($i['period'], (int)$i['years'], $i['type'])) ?></td>
        <td class="num"><?= e(money($i['unit_net'])) ?><?php if ((float)$i['setup_net'] > 0): ?><br><?= e(money($i['setup_net'])) ?><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <div class="totals">
    <div><span><?= e(t('cart.subtotal')) ?></span><span><?= e(money($o['subtotal'])) ?></span></div>
    <div><span><?= e(t('cart.vat', ['rate' => rtrim(rtrim(number_format((float)$o['vat_rate'], 2, '.', ''), '0'), '.')])) ?></span><span><?= e(money($o['vat_amount'])) ?></span></div>
    <div class="grand"><span><?= e(t('cart.total')) ?></span><span><?= e(money($o['total'])) ?></span></div>
  </div>
  <?php if ((float)$o['vat_rate'] == 0.0 && !empty($b['vat_id'])): ?><p class="hint"><?= e(t('invoice.reverse_charge')) ?></p><?php endif; ?>
  <?php if ($o['status'] === 'pending' && $o['payment_method'] === 'invoice'): ?>
    <p style="margin-top:24px"><?= e(t('invoice.pay_within', ['days' => $inv['days'] ?? 14])) ?><br>
    <?= e($inv['holder'] ?? '') ?> · IBAN <span class="mono"><?= e($inv['iban'] ?? '') ?></span> · BIC <span class="mono"><?= e($inv['bic'] ?? '') ?></span> · <?= e(t('pay.reference')) ?> <span class="mono"><?= e($o['number']) ?></span></p>
  <?php endif; ?>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
