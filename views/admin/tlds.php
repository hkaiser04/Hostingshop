<?php /** @var array $tlds */ ?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.tlds')) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <form method="post" action="<?= e(url('admin/tlds')) ?>">
    <?= csrf_field() ?>
    <div class="tablewrap"><table class="table">
      <thead><tr><th><?= e(t('domain.tld')) ?></th><th><?= e(t('domain.register')) ?></th><th><?= e(t('domain.renew')) ?></th><th>Transfer</th><th><?= e(t('admin.active')) ?></th></tr></thead>
      <tbody>
      <?php foreach ($tlds as $d): $k = e($d['tld']); ?>
        <tr>
          <td class="mono">.<?= $k ?></td>
          <td><input type="text" inputmode="decimal" aria-label="<?= e(t('domain.register')) ?> .<?= $k ?>" name="tld[<?= $k ?>][register]" value="<?= e(number_format((float)$d['price_register'], 2, '.', '')) ?>" style="max-width:110px"></td>
          <td><input type="text" inputmode="decimal" aria-label="<?= e(t('domain.renew')) ?> .<?= $k ?>" name="tld[<?= $k ?>][renew]" value="<?= e(number_format((float)$d['price_renew'], 2, '.', '')) ?>" style="max-width:110px"></td>
          <td><input type="text" inputmode="decimal" aria-label="Transfer .<?= $k ?>" name="tld[<?= $k ?>][transfer]" value="<?= e(number_format((float)$d['price_transfer'], 2, '.', '')) ?>" style="max-width:110px"></td>
          <td><input type="checkbox" aria-label="<?= e(t('admin.active')) ?> .<?= $k ?>" name="tld[<?= $k ?>][active]" value="1" <?= $d['active'] ? 'checked' : '' ?>></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <h2 style="margin-top:28px"><?= e(t('admin.add_tld')) ?></h2>
    <div class="grid2" style="max-width:640px;margin-top:12px">
      <div class="field"><label for="new_tld"><?= e(t('domain.tld')) ?></label><input id="new_tld" type="text" name="new_tld" placeholder="shop"></div>
      <div class="field"><label for="new_register"><?= e(t('domain.register')) ?></label><input id="new_register" type="text" inputmode="decimal" name="new_register"></div>
      <div class="field"><label for="new_renew"><?= e(t('domain.renew')) ?></label><input id="new_renew" type="text" inputmode="decimal" name="new_renew"></div>
    </div>
    <p style="margin-top:20px"><button class="btn" type="submit"><?= e(t('account.save')) ?></button></p>
  </form>
</div>
