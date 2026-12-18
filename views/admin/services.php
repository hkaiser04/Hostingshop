<?php /** @var array $services @var string $status */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.services')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <p class="row" style="margin-bottom:16px">
    <?php foreach (['' => 'admin.all', 'pending' => 'status.pending', 'transferring' => 'status.transferring', 'active' => 'status.active', 'suspended' => 'status.suspended', 'failed' => 'status.failed', 'terminated' => 'status.terminated'] as $k => $label): ?>
      <a class="btn small <?= $status === $k ? '' : 'ghost' ?>" href="<?= e(url('admin/services', $k ? ['status' => $k] : [])) ?>"><?= e(t($label)) ?></a>
    <?php endforeach; ?>
  </p>
  <div class="tablewrap"><table class="table">
    <thead><tr><th>#</th><th><?= e(t('account.service')) ?></th><th><?= e(t('auth.email')) ?></th><th><?= e(t('account.status')) ?></th><th><?= e(t('account.next_due')) ?></th><th></th></tr></thead>
    <tbody>
    <?php foreach ($services as $s): ?>
      <tr>
        <td class="mono"><?= (int)$s['id'] ?></td>
        <td><b class="mono"><?= e($s['label']) ?></b><br><span class="muted"><?= e(t('nav.' . $s['type'])) ?></span><?php if ($s['error']): ?><br><span style="color:var(--bad);font-size:.85rem"><?= e(mb_strimwidth((string)$s['error'], 0, 140, '…')) ?></span><?php endif; ?></td>
        <td><?= e($s['email']) ?></td><td><?= badge($s['status']) ?></td><td><?= e((string)$s['next_due']) ?></td>
        <td class="num">
          <?php foreach (['pending' => ['activate'], 'transferring' => ['checktransfer'], 'failed' => ['activate', 'terminate'], 'active' => ['suspend', 'terminate'], 'suspended' => ['unsuspend', 'terminate']][$s['status']] ?? [] as $a): ?>
            <form class="inline" method="post" action="<?= e(url('admin/services/' . $s['id'] . '/' . $a)) ?>"><?= csrf_field() ?><button class="btn small <?= $a === 'terminate' ? 'danger' : 'ghost' ?>" type="submit"><?= e(t('admin.action.' . $a)) ?></button></form>
          <?php endforeach; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
