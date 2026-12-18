<?php /** @var array $rows */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.log')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="tablewrap"><table class="table">
    <thead><tr><th><?= e(t('account.date')) ?> (UTC)</th><th><?= e(t('account.service')) ?></th><th>Action</th><th></th><th><?= e(t('admin.message')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="mono"><?= e($r['created_at']) ?></td>
        <td>#<?= (int)$r['service_id'] ?> <span class="muted"><?= e((string)$r['label']) ?></span></td>
        <td class="mono"><?= e($r['action']) ?></td>
        <td><?= $r['ok'] ? badge('active') : badge('failed') ?></td>
        <td style="overflow-wrap:anywhere"><?= e(mb_strimwidth((string)$r['message'], 0, 300, '…')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
