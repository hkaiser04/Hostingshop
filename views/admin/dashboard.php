<?php /** @var array $stats @var array $failed @var array $recent */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.dashboard')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="stats">
    <div class="stat"><b><?= (int)$stats['orders_open'] ?></b><span><?= e(t('admin.stat.orders_open')) ?></span></div>
    <div class="stat"><b><?= (int)$stats['services_failed'] ?></b><span><?= e(t('admin.stat.failed')) ?></span></div>
    <div class="stat"><b><?= (int)$stats['services_active'] ?></b><span><?= e(t('admin.stat.active')) ?></span></div>
    <div class="stat"><b><?= (int)$stats['customers'] ?></b><span><?= e(t('admin.stat.customers')) ?></span></div>
    <div class="stat"><b><?= e(money($stats['revenue'])) ?></b><span><?= e(t('admin.stat.revenue')) ?></span></div>
  </div>

  <?php if ($failed): ?>
    <h2><?= e(t('admin.needs_attention')) ?></h2>
    <div class="tablewrap" style="margin:12px 0 28px"><table class="table"><tbody>
      <?php foreach ($failed as $s): ?>
        <tr><td class="mono">#<?= (int)$s['id'] ?> <?= e($s['label']) ?></td><td><?= e(t('nav.' . $s['type'])) ?></td><td class="muted"><?= e(mb_strimwidth((string)$s['error'], 0, 90, '…')) ?></td>
        <td class="num"><form class="inline" method="post" action="<?= e(url('admin/services/' . $s['id'] . '/activate')) ?>"><?= csrf_field() ?><button class="btn small" type="submit"><?= e(t('admin.retry')) ?></button></form></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>

  <h2><?= e(t('admin.recent_orders')) ?></h2>
  <div class="tablewrap" style="margin-top:12px"><table class="table"><tbody>
    <?php foreach ($recent as $o): ?>
      <tr><td><a class="mono" href="<?= e(url('admin/orders/' . $o['id'])) ?>"><?= e($o['number']) ?></a></td><td><?= e($o['email']) ?></td><td><?= badge($o['status']) ?></td><td class="num"><?= e(money($o['total'])) ?></td></tr>
    <?php endforeach; ?>
  </tbody></table></div>
</div>
