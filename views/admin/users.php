<?php /** @var array $users */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.users')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <div class="tablewrap"><table class="table">
    <thead><tr><th>#</th><th><?= e(t('auth.name')) ?></th><th><?= e(t('auth.email')) ?></th><th><?= e(t('auth.country')) ?></th><th class="num"><?= e(t('account.services')) ?></th><th><?= e(t('admin.twofa')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr><td class="mono"><?= (int)$u['id'] ?></td><td><?= e($u['name']) ?><?= $u['company'] ? '<br><span class="muted">' . e($u['company']) . '</span>' : '' ?></td><td><?= e($u['email']) ?><?= $u['role'] === 'admin' ? ' <span class="tag">admin</span>' : '' ?></td><td><?= e($u['country']) ?></td><td class="num"><?= (int)$u['services'] ?></td>
      <td><?php if ($u['totp_enabled']): ?><form class="inline" method="post" action="<?= e(url('admin/users/' . $u['id'] . '/reset2fa')) ?>"><?= csrf_field() ?><button class="btn small ghost" type="submit"><?= e(t('admin.reset_2fa')) ?></button></form><?php else: ?><span class="muted">–</span><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
