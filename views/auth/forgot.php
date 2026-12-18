<div class="wrap section">
  <div class="narrow">
    <h1 style="font-size:2rem;margin-bottom:12px"><?= e(t('auth.forgot_title')) ?></h1>
    <p class="muted" style="margin-bottom:24px"><?= e(t('auth.forgot_text')) ?></p>
    <form class="box" method="post" action="<?= e(url('forgot')) ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="email"><?= e(t('auth.email')) ?></label><input id="email" type="email" name="email" required autocomplete="username"></div>
      <button class="btn block" style="margin-top:20px" type="submit"><?= e(t('auth.send_link')) ?></button>
    </form>
    <p style="margin-top:16px"><a href="<?= e(url('login')) ?>"><?= e(t('auth.back_login')) ?></a></p>
  </div>
</div>
