<div class="wrap section">
  <div class="narrow">
    <h1 style="font-size:2rem;margin-bottom:12px"><?= e(t('auth.2fa_title')) ?></h1>
    <p class="muted" style="margin-bottom:24px"><?= e(t('auth.2fa_text')) ?></p>
    <form class="box" method="post" action="<?= e(url('login/2fa')) ?>">
      <?= csrf_field() ?>
      <div class="field">
        <label for="code"><?= e(t('auth.2fa_code')) ?></label>
        <input id="code" type="text" name="code" required autofocus autocomplete="one-time-code" inputmode="text" maxlength="20" autocapitalize="none" spellcheck="false" class="mono">
        <p class="hint"><?= e(t('auth.2fa_hint')) ?></p>
      </div>
      <button class="btn block" style="margin-top:20px" type="submit"><?= e(t('auth.2fa_verify')) ?></button>
    </form>
    <p style="margin-top:16px"><a href="<?= e(url('login')) ?>"><?= e(t('auth.back_login')) ?></a></p>
  </div>
</div>
