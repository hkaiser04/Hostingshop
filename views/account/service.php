<?php /** @var array $s */
$show = [
    'hosting' => ['domain', 'panel_url', 'panel_user', 'ftp_host', 'ftp_user'],
    'vm' => ['hostname', 'os', 'ip', 'username', 'cores', 'ram_mb', 'disk_gb'],
    'voip' => ['sip_host', 'username', 'channels', 'codecs'],
    'domain' => ['domain'],
][$s['type']] ?? [];
$secretKeys = ['hosting' => ['panel_password', 'ftp_password'], 'vm' => ['password'], 'voip' => ['password']][$s['type']] ?? [];
?>
<div class="wrap">
  <div class="page-head"><h1 class="mono" style="font-size:2rem"><?= e($s['label']) ?></h1><p><?= badge($s['status']) ?> · <?= e(t('nav.' . $s['type'])) ?></p></div>
  <?php require __DIR__ . '/_nav.php'; ?>

  <?php if ($s['status'] === 'pending'): ?>
    <div class="box"><p><?= e(t('service.pending')) ?></p></div>
  <?php elseif ($s['status'] === 'transferring'): ?>
    <div class="box stack">
      <h2><?= e(t('transfer.running_title')) ?></h2>
      <p><?= e(t('transfer.running_text', ['domain' => $s['label']])) ?></p>
      <ul class="ticks">
        <li><?= e(t('transfer.running_1')) ?></li>
        <li><?= e(t('transfer.running_2')) ?></li>
        <li><?= e(t('transfer.running_3')) ?></li>
      </ul>
      <?php if (!empty($s['data']['started'])): ?><p class="hint"><?= e(t('transfer.started', ['date' => date(lang() === 'de' ? 'd.m.Y' : 'Y-m-d', strtotime((string)$s['data']['started']))])) ?></p><?php endif; ?>
    </div>
  <?php elseif ($s['status'] === 'failed' && $s['type'] === 'domain' && ($s['cfg']['mode'] ?? '') === 'transfer'): ?>
    <div class="box stack">
      <h2><?= e(t('transfer.failed_title')) ?></h2>
      <p><?= e(t('transfer.failed_text', ['domain' => $s['label']])) ?></p>
      <form method="post" action="<?= e(url('account/service/' . (int)$s['id'] . '/transfer-code')) ?>" class="stack" style="max-width:420px">
        <?= csrf_field() ?>
        <div class="field">
          <label for="auth_code"><?= e(t('transfer.code')) ?></label>
          <input id="auth_code" type="text" name="auth_code" required minlength="4" maxlength="128" autocomplete="off" autocapitalize="none" spellcheck="false">
        </div>
        <button class="btn" type="submit"><?= e(t('transfer.resubmit')) ?></button>
      </form>
    </div>
  <?php elseif ($s['status'] === 'failed'): ?>
    <div class="box"><p><?= e(t('service.failed')) ?></p></div>
  <?php else: ?>
    <div class="split" style="margin-top:0">
      <section class="box">
        <h2><?= e(t('service.details')) ?></h2>
        <dl class="kv">
          <?php foreach ($show as $k): if (!isset($s['data'][$k]) || $s['data'][$k] === '') { continue; } ?>
            <dt><?= e(t('field.' . $k)) ?></dt>
            <dd class="mono"><?php if ($k === 'panel_url'): ?><a href="<?= e($s['data'][$k]) ?>" target="_blank" rel="noopener"><?= e($s['data'][$k]) ?></a><?php else: ?><?= e($s['data'][$k]) ?><?php endif; ?></dd>
          <?php endforeach; ?>
          <?php if ($s['next_due']): ?><dt><?= e(t('account.next_due')) ?></dt><dd><?= e(date(lang() === 'de' ? 'd.m.Y' : 'Y-m-d', strtotime($s['next_due']))) ?></dd><?php endif; ?>
        </dl>
      </section>
      <?php if ($secretKeys && $s['secret']): ?>
        <section class="box">
          <h2><?= e(t('service.credentials')) ?></h2>
          <dl class="kv">
            <?php foreach ($secretKeys as $k): ?>
              <dt><?= e(t('field.' . $k)) ?></dt><dd><span class="secret" data-secret="<?= e($k) ?>">••••••••••••</span></dd>
            <?php endforeach; ?>
          </dl>
          <p style="margin-top:16px"><button class="btn small" type="button" data-reveal="<?= e(url('account/service/' . $s['id'] . '/reveal')) ?>"><?= e(t('service.show')) ?></button></p>
          <p class="hint"><?= e(t('service.change_pw')) ?></p>
        </section>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>
