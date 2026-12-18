<?php /** @var bool $enabled @var int $remaining @var ?array $newCodes @var ?string $secret @var ?string $secretGrouped @var ?string $uri */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('account.security')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>

  <?php if ($newCodes): ?>
    <section class="box stack" style="max-width:620px;margin-bottom:24px;border-color:var(--warn)">
      <h2><?= e(t('security.recovery_new')) ?></h2>
      <p><?= e(t('security.recovery_warning')) ?></p>
      <ul class="mono" style="list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 24px">
        <?php foreach ($newCodes as $c): ?><li><?= e($c) ?></li><?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <?php if ($enabled): ?>
    <section class="box stack" style="max-width:620px">
      <h2><?= e(t('security.title_on')) ?> <?= badge('active') ?></h2>
      <p><?= e(t('security.recovery_remaining', ['n' => $remaining])) ?></p>
    </section>

    <section class="box" style="max-width:620px;margin-top:20px">
      <h2><?= e(t('security.recovery_title')) ?></h2>
      <p class="muted" style="margin-bottom:16px"><?= e(t('security.recovery_text')) ?></p>
      <form method="post" action="<?= e(url('account/security/recovery')) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="rec_pw"><?= e(t('security.password_confirm')) ?></label><input id="rec_pw" type="password" name="password" required autocomplete="current-password"></div>
        <button class="btn ghost" style="margin-top:16px" type="submit"><?= e(t('security.regenerate')) ?></button>
      </form>
    </section>

    <section class="box" style="max-width:620px;margin-top:20px">
      <h2><?= e(t('security.disable_title')) ?></h2>
      <form method="post" action="<?= e(url('account/security/disable')) ?>">
        <?= csrf_field() ?>
        <div class="grid2">
          <div class="field"><label for="dis_pw"><?= e(t('security.password_confirm')) ?></label><input id="dis_pw" type="password" name="password" required autocomplete="current-password"></div>
          <div class="field"><label for="dis_code"><?= e(t('auth.2fa_code')) ?></label><input id="dis_code" type="text" name="code" required autocomplete="one-time-code" maxlength="20" class="mono"></div>
        </div>
        <button class="btn danger" style="margin-top:16px" type="submit"><?= e(t('security.disable')) ?></button>
      </form>
    </section>
  <?php else: ?>
    <section class="box stack" style="max-width:620px">
      <h2><?= e(t('security.title_off')) ?></h2>
      <p><?= e(t('security.intro')) ?></p>
      <ol style="padding-left:20px;margin:20px 0 0;display:grid;gap:14px">
        <li><?= e(t('security.step1')) ?></li>
        <li>
          <?= e(t('security.step2')) ?>
          <p style="margin-top:8px"><span class="secret" style="font-size:1.1rem;letter-spacing:.05em;user-select:all"><?= e($secretGrouped) ?></span></p>
          <p class="hint"><a href="<?= e($uri) ?>"><?= e(t('security.open_app')) ?></a> · <?= e(t('security.key_note')) ?></p>
        </li>
        <li><?= e(t('security.step3')) ?></li>
      </ol>
      <form method="post" action="<?= e(url('account/security/enable')) ?>">
        <?= csrf_field() ?>
        <div class="field" style="max-width:260px"><label for="code"><?= e(t('security.code_label')) ?></label><input id="code" type="text" name="code" required inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" class="mono"></div>
        <button class="btn" style="margin-top:16px" type="submit"><?= e(t('security.enable')) ?></button>
      </form>
    </section>
  <?php endif; ?>
</div>
