<?php /** @var array $lines @var float $subtotal @var float $rate @var float $vat */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('cart.title')) ?></h1></div>
  <?php if (!$lines): ?>
    <div class="box stack" style="margin-top:24px">
      <p><?= e(t('cart.empty')) ?></p>
      <div class="row">
        <a class="btn" href="<?= e(url('shop/hosting')) ?>"><?= e(t('nav.hosting')) ?></a>
        <a class="btn ghost" href="<?= e(url('shop/vm')) ?>"><?= e(t('nav.vm')) ?></a>
        <a class="btn ghost" href="<?= e(url('shop/voip')) ?>"><?= e(t('nav.voip')) ?></a>
        <a class="btn ghost" href="<?= e(url('domains')) ?>"><?= e(t('nav.domains')) ?></a>
      </div>
    </div>
  <?php else: ?>
    <div class="tablewrap" style="margin-top:24px">
      <table class="table">
        <thead><tr><th><?= e(t('cart.item')) ?></th><th><?= e(t('cart.billing')) ?></th><th class="num"><?= e(t('cart.price')) ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lines as $l): ?>
          <tr>
            <td>
              <b><?= e($l['title']) ?></b><br>
              <span class="muted"><?= e(t('nav.' . $l['type'])) ?><?php if (($l['cfg']['mode'] ?? '') === 'transfer'): ?> · <?= e(t('transfer.suffix')) ?> · <?= e(t('transfer.code_saved')) ?><?php endif; ?>
              <?php if ($l['type'] === 'hosting'): ?> · <span class="mono"><?= e($l['cfg']['domain'] ?? '') ?></span><?php endif; ?>
              <?php if ($l['type'] === 'vm'): ?> · <?= e($l['cfg']['os'] ?? '') ?><?php if (!empty($l['cfg']['hostname'])): ?> · <span class="mono"><?= e($l['cfg']['hostname']) ?></span><?php endif; ?><?php endif; ?></span>
            </td>
            <td><?= e(period_label($l['period'], (int)$l['years'], $l['type'])) ?></td>
            <td class="num">
              <?= e(money($l['unit_net'])) ?>
              <?php if ($l['setup_net'] > 0): ?><br><span class="muted">+ <?= e(money($l['setup_net'])) ?> <?= e(t('cart.setup')) ?></span><?php endif; ?>
            </td>
            <td class="num">
              <form method="post" action="<?= e(url('cart/remove')) ?>" class="inline">
                <?= csrf_field() ?><input type="hidden" name="key" value="<?= e($l['key']) ?>">
                <button class="linkbtn" type="submit"><?= e(t('cart.remove')) ?><span class="sr"> <?= e($l['title']) ?></span></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="totals">
      <div><span><?= e(t('cart.subtotal')) ?></span><span><?= e(money($subtotal)) ?></span></div>
      <div><span><?= e(t('cart.vat', ['rate' => rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.')])) ?></span><span><?= e(money($vat)) ?></span></div>
      <div class="grand"><span><?= e(t('cart.total')) ?></span><span><?= e(money($subtotal + $vat)) ?></span></div>
    </div>
    <p class="row" style="justify-content:flex-end;margin-top:20px">
      <a class="btn" href="<?= e(url('checkout')) ?>"><?= e(t('cart.checkout')) ?></a>
    </p>
  <?php endif; ?>
</div>
