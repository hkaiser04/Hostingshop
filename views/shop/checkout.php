<?php /** @var array $lines @var float $subtotal @var float $rate @var float $vat @var array $methods @var ?array $user */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('checkout.title')) ?></h1></div>
  <form class="split" method="post" action="<?= e(url('checkout')) ?>">
    <?= csrf_field() ?>
    <div class="stack">
      <section class="box">
        <h2><?= e(t('checkout.billing')) ?></h2>
        <p>
          <?php if (!empty($user['company'])): ?><b><?= e($user['company']) ?></b><br><?php endif; ?>
          <?= e($user['name']) ?><br><?= e($user['street']) ?><br><?= e($user['zip'] . ' ' . $user['city']) ?><br><?= e(\App\Core\Countries::list()[$user['country']] ?? $user['country']) ?>
          <?php if (!empty($user['vat_id'])): ?><br><span class="muted"><?= e(t('auth.vat_id')) ?>:</span> <span class="mono"><?= e($user['vat_id']) ?></span><?php endif; ?>
        </p>
        <p class="hint"><a href="<?= e(url('account/profile')) ?>"><?= e(t('checkout.edit_billing')) ?></a></p>
      </section>

      <section class="box">
        <h2><?= e(t('checkout.payment')) ?></h2>
        <fieldset class="choice" style="border:0;padding:0;margin:0">
          <legend class="sr"><?= e(t('checkout.payment')) ?></legend>
          <?php foreach ($methods as $i => $m): ?>
            <label>
              <input type="radio" name="method" value="<?= e($m) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
              <span><?= e(t('pay.' . $m)) ?><br><span class="muted" style="font-weight:400;font-size:.88rem"><?= e(t('pay.' . $m . '.hint')) ?></span></span>
            </label>
          <?php endforeach; ?>
        </fieldset>
      </section>

      <label class="check box">
        <input type="checkbox" name="terms" value="1" required>
        <span><?= t('checkout.terms', [
            'terms' => '<a href="' . e(url('page/terms')) . '" target="_blank" rel="noopener">' . e(t('legal.terms')) . '</a>',
            'privacy' => '<a href="' . e(url('page/privacy')) . '" target="_blank" rel="noopener">' . e(t('legal.privacy')) . '</a>',
        ]) ?></span>
      </label>
    </div>

    <aside class="box sticky">
      <h2><?= e(t('checkout.summary')) ?></h2>
      <ul style="list-style:none;padding:0;margin:0;display:grid;gap:10px">
        <?php foreach ($lines as $l): ?>
          <li class="row between" style="flex-wrap:nowrap;align-items:flex-start">
            <span><?= e($l['title']) ?><?= ($l['cfg']['mode'] ?? '') === 'transfer' ? ' (' . e(t('transfer.suffix')) . ')' : '' ?><br><span class="muted"><?= e(period_label($l['period'], (int)$l['years'], $l['type'])) ?></span></span>
            <span class="num"><?= e(money($l['unit_net'] + $l['setup_net'])) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="totals" style="width:100%">
        <div><span><?= e(t('cart.subtotal')) ?></span><span><?= e(money($subtotal)) ?></span></div>
        <div><span><?= e(t('cart.vat', ['rate' => rtrim(rtrim(number_format($rate, 2, '.', ''), '0'), '.')])) ?></span><span><?= e(money($vat)) ?></span></div>
        <div class="grand"><span><?= e(t('cart.total')) ?></span><span><?= e(money($subtotal + $vat)) ?></span></div>
      </div>
      <?php if ($rate == 0.0): ?><p class="hint"><?= e(t('checkout.no_vat')) ?></p><?php endif; ?>
      <button class="btn block" type="submit" style="margin-top:18px"><?= e(t('checkout.place')) ?></button>
    </aside>
  </form>
</div>
