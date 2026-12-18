<?php
/** @var string $q @var ?string $domain @var ?array $result @var ?string $error @var ?array $tldPrice @var array $tlds */
$free = $result && ($result['registered'] ?? null) === false;
$registered = $result && ($result['registered'] ?? null) === true;
$locked = $registered && (bool)preg_grep('/transfer\s*prohibited/i', (array)($result['status'] ?? []));
$fmt = static fn(?string $d) => $d ? (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? date(lang() === 'de' ? 'd.m.Y' : 'Y-m-d', strtotime($d)) : $d) : '–';
?>
<div class="wrap">
  <div class="page-head">
    <h1><?= e(t('transfer.title')) ?></h1>
    <p><?= e(t('transfer.intro')) ?></p>
  </div>

  <form class="search" method="get" action="<?= e(url('transfer')) ?>" role="search" style="max-width:720px">
    <label class="sr" for="domain"><?= e(t('whois.label')) ?></label>
    <input id="domain" type="search" name="domain" value="<?= e($q) ?>" placeholder="<?= e(t('whois.placeholder')) ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required>
    <button class="btn" type="submit"><?= e(t('transfer.check')) ?></button>
  </form>

  <?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>

  <?php if ($domain && $tldPrice): ?>
    <section class="box stack" style="margin-top:28px">
      <h2 class="mono" style="font-size:1.4rem;overflow-wrap:anywhere"><?= e($domain) ?></h2>

      <?php if ($free): ?>
        <p><?= e(t('transfer.is_free', ['domain' => $domain])) ?></p>
        <form method="post" action="<?= e(url('cart/add')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="domain"><input type="hidden" name="domain" value="<?= e($domain) ?>"><input type="hidden" name="years" value="1">
          <button class="btn" type="submit"><?= e(t('whois.register')) ?> · <?= e(money($tldPrice['price_register'])) ?></button>
        </form>
      <?php else: ?>
        <?php if ($registered): ?>
          <dl class="kv">
            <dt><?= e(t('whois.registrar')) ?></dt><dd><?= e($result['registrar'] ?: '–') ?></dd>
            <dt><?= e(t('whois.expires')) ?></dt><dd><?= e($fmt($result['expires'] ?? null)) ?></dd>
            <dt><?= e(t('whois.status')) ?></dt><dd class="mono"><?= e($result['status'] ? implode(', ', $result['status']) : '–') ?></dd>
          </dl>
          <?php if ($locked): ?><div class="flash warn" role="status" style="margin:12px 0 0"><?= e(t('transfer.locked')) ?></div><?php endif; ?>
        <?php endif; ?>

        <form method="post" action="<?= e(url('cart/add')) ?>" class="stack" style="max-width:480px">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="domain"><input type="hidden" name="mode" value="transfer"><input type="hidden" name="domain" value="<?= e($domain) ?>">
          <div class="field">
            <label for="auth_code"><?= e(t('transfer.code')) ?></label>
            <input id="auth_code" type="text" name="auth_code" required minlength="4" maxlength="128" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="auth_hint">
            <p class="hint" id="auth_hint"><?= e(t('transfer.code_hint')) ?></p>
          </div>
          <p><b><?= e(money($tldPrice['price_transfer'])) ?></b> <span class="muted"><?= e(t('transfer.price_note')) ?></span></p>
          <button class="btn" type="submit"><?= e(t('transfer.add')) ?></button>
        </form>
        <p class="hint"><?= e(t('transfer.with_hosting')) ?> <a href="<?= e(url('shop/hosting')) ?>"><?= e(t('nav.hosting')) ?></a></p>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <h2 style="margin-top:48px"><?= e(t('transfer.steps_title')) ?></h2>
  <ol class="steps" style="margin:16px 0 0;padding-left:1.3em;max-width:70ch;display:grid;gap:10px">
    <li><?= e(t('transfer.step1')) ?></li>
    <li><?= e(t('transfer.step2')) ?></li>
    <li><?= e(t('transfer.step3')) ?></li>
    <li><?= e(t('transfer.step4')) ?></li>
    <li><?= e(t('transfer.step5')) ?></li>
  </ol>

  <h2 style="margin-top:48px"><?= e(t('transfer.prices')) ?></h2>
  <div class="tablewrap" style="margin-top:16px">
    <table class="table">
      <thead><tr><th><?= e(t('domain.tld')) ?></th><th class="num"><?= e(t('domain.transfer')) ?></th><th class="num"><?= e(t('domain.renew')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($tlds as $d): ?>
          <tr><td class="mono">.<?= e($d['tld']) ?></td><td class="num"><?= e(money($d['price_transfer'])) ?></td><td class="num"><?= e(money($d['price_renew'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="hint"><?= e(t('price.net_note')) ?></p>
</div>
