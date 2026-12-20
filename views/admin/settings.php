<?php /** @var string $design */ ?>
<div class="wrap">
  <?php require __DIR__ . '/_nav.php'; ?>
  <h1><?= e(t('admin.settings')) ?></h1>

  <form method="post" action="<?= e(url('admin/settings')) ?>" class="stack" style="margin-top:24px">
    <?= csrf_field() ?>
    <div>
      <h2><?= e(t('admin.design')) ?></h2>
      <p class="muted" style="margin-top:8px;max-width:64ch"><?= e(t('admin.design_intro')) ?></p>
    </div>
    <fieldset class="design-picker">
      <legend class="sr"><?= e(t('admin.design')) ?></legend>
      <?php foreach (\App\Services\Settings::DESIGNS as $d): ?>
        <label class="design-card">
          <input type="radio" name="design" value="<?= e($d) ?>"<?= $design === $d ? ' checked' : '' ?>>
          <img src="<?= e(asset('img/design-' . $d . '.png')) ?>" alt="" width="360" height="270" loading="lazy">
          <span class="design-name"><?= e(t('design.' . $d . '.name')) ?><?php if ($design === $d): ?> <em class="badge s-active"><i></i><?= e(t('admin.design_active')) ?></em><?php endif; ?></span>
          <span class="muted"><?= e(t('design.' . $d . '.text')) ?></span>
          <a href="<?= e(url('', ['preview' => $d])) ?>" target="_blank" rel="noopener"><?= e(t('admin.design_preview')) ?></a>
        </label>
      <?php endforeach; ?>
    </fieldset>
    <div><button class="btn" type="submit"><?= e(t('admin.save')) ?></button></div>
  </form>
</div>
