<div class="wrap section">
  <div class="narrow" style="max-width:720px">
    <h1 style="font-size:2rem;margin-bottom:24px"><?= e(t('auth.register')) ?></h1>
    <form class="box" method="post" action="<?= e(url('register')) ?>">
      <?= csrf_field() ?>
      <div class="grid2">
        <div class="field"><label for="name"><?= e(t('auth.name')) ?></label><input id="name" type="text" name="name" required autocomplete="name" value="<?= old('name') ?>"></div>
        <div class="field"><label for="company"><?= e(t('auth.company')) ?></label><input id="company" type="text" name="company" autocomplete="organization" value="<?= old('company') ?>"></div>
        <div class="field"><label for="email"><?= e(t('auth.email')) ?></label><input id="email" type="email" name="email" required autocomplete="email" value="<?= old('email') ?>"></div>
        <div class="field"><label for="password"><?= e(t('auth.password')) ?></label><input id="password" type="password" name="password" required minlength="10" autocomplete="new-password"><p class="hint"><?= e(t('auth.password_hint')) ?></p></div>
        <div class="field"><label for="street"><?= e(t('auth.street')) ?></label><input id="street" type="text" name="street" required autocomplete="street-address" value="<?= old('street') ?>"></div>
        <div class="field"><label for="zip"><?= e(t('auth.zip')) ?></label><input id="zip" type="text" name="zip" required autocomplete="postal-code" value="<?= old('zip') ?>"></div>
        <div class="field"><label for="city"><?= e(t('auth.city')) ?></label><input id="city" type="text" name="city" required autocomplete="address-level2" value="<?= old('city') ?>"></div>
        <div class="field"><label for="country"><?= e(t('auth.country')) ?></label><select id="country" name="country" required autocomplete="country"><?= country_options($_POST['country'] ?? (string)\App\Core\Config::get('app.home_country', 'AT')) ?></select></div>
        <div class="field"><label for="vat_id"><?= e(t('auth.vat_id')) ?></label><input id="vat_id" type="text" name="vat_id" placeholder="ATU12345678" autocapitalize="characters" value="<?= old('vat_id') ?>"><p class="hint"><?= e(t('auth.vat_hint')) ?></p></div>
        <div class="field"><label for="phone"><?= e(t('auth.phone')) ?></label><input id="phone" type="text" name="phone" autocomplete="tel" value="<?= old('phone') ?>"></div>
      </div>
      <button class="btn block" style="margin-top:24px" type="submit"><?= e(t('auth.create')) ?></button>
    </form>
    <p class="muted" style="margin-top:16px"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('login')) ?>"><?= e(t('auth.login')) ?></a></p>
  </div>
</div>
