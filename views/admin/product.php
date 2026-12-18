<?php /** @var array $p @var array $fields @var array $specs */
$name = json_decode((string)$p['name'], true) ?: [];
$desc = json_decode((string)$p['description'], true) ?: [];
$feat = json_decode((string)$p['features'], true) ?: [];
$id = $p['id'] ?: 'new';
?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('admin.product')) ?>: <?= e(t('nav.' . $p['type'])) ?></h1></div>
  <?php require __DIR__ . '/_nav.php'; ?>
  <form class="box stack" style="max-width:820px" method="post" action="<?= e(url('admin/products/' . $id)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="<?= e($p['type']) ?>">
    <div class="grid2">
      <div class="field"><label for="slug">Slug</label><input id="slug" type="text" name="slug" required pattern="[A-Za-z0-9-]+" value="<?= e($p['slug']) ?>"></div>
      <div class="field"><label for="sort"><?= e(t('admin.sort')) ?></label><input id="sort" type="number" name="sort" value="<?= (int)$p['sort'] ?>"></div>
    </div>
    <?php foreach (\App\Core\I18n::langs() as $l): ?>
      <fieldset class="stack" style="border:1px solid var(--line);border-radius:6px;padding:16px">
        <legend><b><?= e(strtoupper($l)) ?></b></legend>
        <div class="field"><label for="name_<?= e($l) ?>"><?= e(t('admin.name')) ?></label><input id="name_<?= e($l) ?>" type="text" name="name_<?= e($l) ?>" value="<?= e($name[$l] ?? '') ?>"></div>
        <div class="field"><label for="desc_<?= e($l) ?>"><?= e(t('admin.description')) ?></label><input id="desc_<?= e($l) ?>" type="text" name="desc_<?= e($l) ?>" value="<?= e($desc[$l] ?? '') ?>"></div>
        <div class="field"><label for="features_<?= e($l) ?>"><?= e(t('admin.features')) ?></label><textarea id="features_<?= e($l) ?>" name="features_<?= e($l) ?>"><?= e(implode("\n", $feat[$l] ?? [])) ?></textarea></div>
      </fieldset>
    <?php endforeach; ?>
    <h2><?= e(t('admin.specs')) ?></h2>
    <div class="grid2">
      <?php foreach ($fields as $f): ?>
        <div class="field"><label for="spec_<?= e($f) ?>"><?= e(t('spec.' . $f)) ?> <span class="muted mono">(<?= e($f) ?>)</span></label><input id="spec_<?= e($f) ?>" type="number" name="spec_<?= e($f) ?>" value="<?= (int)($specs[$f] ?? 0) ?>"></div>
      <?php endforeach; ?>
    </div>
    <h2><?= e(t('admin.prices')) ?></h2>
    <div class="grid2">
      <div class="field"><label for="price_monthly"><?= e(t('period.monthly')) ?> (<?= e(t('price.net')) ?>)</label><input id="price_monthly" type="text" inputmode="decimal" name="price_monthly" value="<?= e(number_format((float)$p['price_monthly'], 2, '.', '')) ?>"></div>
      <div class="field"><label for="price_yearly"><?= e(t('period.yearly')) ?> (<?= e(t('price.net')) ?>)</label><input id="price_yearly" type="text" inputmode="decimal" name="price_yearly" value="<?= e(number_format((float)$p['price_yearly'], 2, '.', '')) ?>"></div>
      <div class="field"><label for="setup_fee"><?= e(t('cart.setup')) ?></label><input id="setup_fee" type="text" inputmode="decimal" name="setup_fee" value="<?= e(number_format((float)$p['setup_fee'], 2, '.', '')) ?>"></div>
    </div>
    <label class="check"><input type="checkbox" name="active" value="1" <?= $p['active'] ? 'checked' : '' ?>><?= e(t('admin.active')) ?></label>
    <label class="check"><input type="checkbox" name="featured" value="1" <?= $p['featured'] ? 'checked' : '' ?>><?= e(t('list.popular')) ?></label>
    <div class="row"><button class="btn" type="submit"><?= e(t('account.save')) ?></button><a class="btn ghost" href="<?= e(url('admin/products')) ?>"><?= e(t('admin.back')) ?></a></div>
  </form>
</div>
