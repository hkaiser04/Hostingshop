<?php /** @var array $services @var array $open */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('account.title')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>

  <?php foreach ($open as $o): ?>
    <div class="flash info row between">
      <span><?= e(t('account.open_order', ['number' => $o['number'], 'total' => money($o['total'])])) ?></span>
      <a class="btn small" href="<?= e(url('account/orders/' . $o['id'])) ?>"><?= e(t('account.pay_now')) ?></a>
    </div>
  <?php endforeach; ?>

  <?php if (!$services): ?>
    <div class="box stack" style="margin-top:20px"><p><?= e(t('account.no_services')) ?></p>
      <p><a class="btn" href="<?= e(url('shop/hosting')) ?>"><?= e(t('account.browse')) ?></a></p></div>
  <?php else: ?>
    <div class="tablewrap" style="margin-top:20px">
      <table class="table">
        <thead><tr><th><?= e(t('account.service')) ?></th><th><?= e(t('account.type')) ?></th><th><?= e(t('account.status')) ?></th><th><?= e(t('account.next_due')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($services as $s): ?>
          <tr>
            <td><b class="mono"><?= e($s['label']) ?></b></td>
            <td><?= e(t('nav.' . $s['type'])) ?></td>
            <td><?= badge($s['status']) ?></td>
            <td><?= $s['next_due'] ? e(date(lang() === 'de' ? 'd.m.Y' : 'Y-m-d', strtotime($s['next_due']))) : '–' ?></td>
            <td class="num"><a href="<?= e(url('account/service/' . $s['id'])) ?>"><?= e(t('account.details')) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
