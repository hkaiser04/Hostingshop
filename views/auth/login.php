<div class="wrap section">
  <div class="narrow">
    <h1 style="font-size:2rem;margin-bottom:24px"><?= e(t('auth.login')) ?></h1>
    <form class="box" method="post" action="<?= e(url('login')) ?>">
      <?= csrf_field() ?>
      <div class="field"><label for="email"><?= e(t('auth.email')) ?></label><input id="email" type="email" name="email" required autocomplete="username" value="<?= old('email') ?>"></div>
      <div class="field"><label for="password"><?= e(t('auth.password')) ?></label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn block" style="margin-top:20px" type="submit"><?= e(t('auth.login')) ?></button>
    </form>
    <p style="margin-top:16px"><a href="<?= e(url('forgot')) ?>"><?= e(t('auth.forgot')) ?></a></p>
    <p class="muted" style="margin-top:8px"><?= e(t('auth.no_account')) ?> <a href="<?= e(url('register')) ?>"><?= e(t('auth.register')) ?></a></p>
  </div>
</div>
