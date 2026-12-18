<?php /** @var string $slug */
$co = (array)\App\Core\Config::get('company', []);
?>
<div class="wrap">
  <div class="page-head"><h1><?= e(t('legal.' . $slug)) ?></h1></div>
  <div class="box stack" style="margin-top:24px;max-width:760px">
    <?php if ($slug === 'imprint'): ?>
      <p><b><?= e($co['name'] ?? '') ?></b><br><?= e($co['street'] ?? '') ?><br><?= e(trim(($co['zip'] ?? '') . ' ' . ($co['city'] ?? ''))) ?></p>
      <p><?= e(t('auth.vat_id')) ?>: <span class="mono"><?= e($co['vat_id'] ?? '') ?></span><br><?= e(t('auth.email')) ?>: <?= e($co['email'] ?? '') ?><br><?= e(t('auth.phone')) ?>: <?= e($co['phone'] ?? '') ?></p>
    <?php endif; ?>
    <p class="muted"><?= e(t('legal.placeholder')) ?></p>
  </div>
</div>
