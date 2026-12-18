<?php /** @var bool $valid @var string $token */ ?>
<div class="wrap section">
  <div class="narrow">
    <h1 style="font-size:2rem;margin-bottom:24px"><?= e(t('auth.reset_title')) ?></h1>
    <?php if (!$valid): ?>
      <div class="box stack">
        <p><?= e(t('auth.reset_invalid')) ?></p>
        <p><a class="btn" href="<?= e(url('forgot')) ?>"><?= e(t('auth.forgot_title')) ?></a></p>
      </div>
    <?php else: ?>
      <form class="box" method="post" action="<?= e(url('reset/' . $token)) ?>">
        <?= csrf_field() ?>
        <div class="field"><label for="password"><?= e(t('auth.password_new')) ?></label><input id="password" type="password" name="password" required minlength="10" autocomplete="new-password"><p class="hint"><?= e(t('auth.password_hint')) ?></p></div>
        <div class="field"><label for="password2"><?= e(t('auth.password_repeat')) ?></label><input id="password2" type="password" name="password2" required minlength="10" autocomplete="new-password"></div>
        <button class="btn block" style="margin-top:20px" type="submit"><?= e(t('auth.reset_save')) ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>
