<?php /** @var ?array $user */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('account.profile')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <form class="box" style="max-width:720px" method="post" action="<?= e(url('account/profile')) ?>">
    <?= csrf_field() ?>
    <div class="grid2">
      <div class="field"><label for="name"><?= e(t('auth.name')) ?></label><input id="name" type="text" name="name" required value="<?= e($user['name']) ?>"></div>
      <div class="field"><label for="company"><?= e(t('auth.company')) ?></label><input id="company" type="text" name="company" value="<?= e($user['company']) ?>"></div>
      <div class="field"><label for="email"><?= e(t('auth.email')) ?></label><input id="email" type="email" value="<?= e($user['email']) ?>" disabled></div>
      <div class="field"><label for="phone"><?= e(t('auth.phone')) ?></label><input id="phone" type="text" name="phone" value="<?= e($user['phone']) ?>"></div>
      <div class="field"><label for="street"><?= e(t('auth.street')) ?></label><input id="street" type="text" name="street" required value="<?= e($user['street']) ?>"></div>
      <div class="field"><label for="zip"><?= e(t('auth.zip')) ?></label><input id="zip" type="text" name="zip" required value="<?= e($user['zip']) ?>"></div>
      <div class="field"><label for="city"><?= e(t('auth.city')) ?></label><input id="city" type="text" name="city" required value="<?= e($user['city']) ?>"></div>
      <div class="field"><label for="country"><?= e(t('auth.country')) ?></label><select id="country" name="country"><?= country_options((string)$user['country']) ?></select></div>
      <div class="field"><label for="vat_id"><?= e(t('auth.vat_id')) ?></label><input id="vat_id" type="text" name="vat_id" value="<?= e($user['vat_id']) ?>"></div>
      <div class="field"><label for="password"><?= e(t('account.new_password')) ?></label><input id="password" type="password" name="password" minlength="10" autocomplete="new-password"><p class="hint"><?= e(t('account.new_password_hint')) ?></p></div>
    </div>
    <button class="btn" style="margin-top:24px" type="submit"><?= e(t('account.save')) ?></button>
  </form>
</div>
