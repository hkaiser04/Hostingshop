<?php /** @var string $type @var array $p @var array $specs @var array $os */
$feat = tr_list($p['features']);
$monthly = (float)$p['price_monthly'];
$yearly = (float)$p['price_yearly'];
$saving = $yearly > 0 && $monthly > 0 ? round((1 - $yearly / ($monthly * 12)) * 100) : 0;
?>
<div class="wrap">
  <div class="page-head">
    <p><a href="<?= e(url('shop/' . $type)) ?>">← <?= e(t('nav.' . $type)) ?></a></p>
    <h1><?= e(tr($p['name'])) ?></h1>
    <p><?= e(tr($p['description'])) ?></p>
  </div>

  <div class="split">
    <div class="stack">
      <div class="box">
        <h2><?= e(t('product.included')) ?></h2>
        <dl class="specs">
          <?php foreach (spec_list($specs) as [$label, $val]): ?><div><dt><?= e($label) ?></dt><dd><?= e($val) ?></dd></div><?php endforeach; ?>
        </dl>
        <?php if ($feat): ?>
          <ul class="ticks"><?php foreach ($feat as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <?php if ($type === 'vm'): ?><p class="hint"><?= e(t('product.vm_note')) ?></p><?php endif; ?>
        <?php if ($type === 'voip'): ?><p class="hint"><?= e(t('product.voip_note')) ?></p><?php endif; ?>
      </div>
    </div>

    <form class="box sticky" method="post" action="<?= e(url('cart/add')) ?>" data-order>
      <?= csrf_field() ?>
      <input type="hidden" name="type" value="<?= e($type) ?>">
      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
      <h2><?= e(t('product.order')) ?></h2>

      <fieldset class="choice" style="border:0;padding:0;margin:0">
        <legend class="sr"><?= e(t('product.billing')) ?></legend>
        <label>
          <input type="radio" name="period" value="monthly" checked
                 data-label="<?= e(money($monthly + (float)$p['setup_fee'])) ?>"
                 data-note="<?= e(t('product.first_month')) ?>">
          <?= e(t('period.monthly')) ?>
          <span class="sub"><?= e(money($monthly)) ?></span>
        </label>
        <?php if ($yearly > 0): ?>
        <label>
          <input type="radio" name="period" value="yearly"
                 data-label="<?= e(money($yearly + (float)$p['setup_fee'])) ?>"
                 data-note="<?= e(t('product.first_year')) ?>">
          <?= e(t('period.yearly')) ?>
          <span class="sub"><?= e(money($yearly)) ?><?php if ($saving > 0): ?><small><?= e(t('product.save', ['pct' => $saving])) ?></small><?php endif; ?></span>
        </label>
        <?php endif; ?>
      </fieldset>

      <?php if ($type === 'hosting'): ?>
        <div class="field">
          <label for="domain"><?= e(t('product.domain')) ?></label>
          <input id="domain" type="text" name="domain" required placeholder="example.com" autocapitalize="none" spellcheck="false" value="<?= e($_POST['domain'] ?? $_GET['domain'] ?? '') ?>">
          <p class="hint"><?= e(t('product.domain_hint')) ?></p>
        </div>
        <?php
          $dm = !empty($_GET['transfer']) ? 'transfer' : (!empty($_GET['register']) ? 'register' : 'own');
          $dm = $_POST['domain_mode'] ?? $dm;
        ?>
        <fieldset class="choice" style="border:0;padding:0;margin:0 0 16px" data-domain-mode>
          <legend class="sr"><?= e(t('product.domain_mode')) ?></legend>
          <?php foreach (['own' => 'product.mode_own', 'register' => 'product.mode_register', 'transfer' => 'product.mode_transfer'] as $v => $label): ?>
            <label><input type="radio" name="domain_mode" value="<?= $v ?>" <?= $dm === $v ? 'checked' : '' ?>><?= e(t($label)) ?></label>
          <?php endforeach; ?>
        </fieldset>
        <div class="field" data-transfer-field <?= $dm === 'transfer' ? '' : 'hidden' ?>>
          <label for="auth_code"><?= e(t('transfer.code')) ?></label>
          <input id="auth_code" type="text" name="auth_code" maxlength="128" autocomplete="off" autocapitalize="none" spellcheck="false" aria-describedby="auth_hint" <?= $dm === 'transfer' ? 'required' : '' ?>>
          <p class="hint" id="auth_hint"><?= e(t('transfer.code_hint')) ?> <a href="<?= e(url('transfer')) ?>"><?= e(t('transfer.more')) ?></a></p>
        </div>
      <?php elseif ($type === 'vm'): ?>
        <div class="field">
          <label for="os"><?= e(t('product.os')) ?></label>
          <select id="os" name="os" required>
            <?php foreach ($os as $k): ?><option value="<?= e($k) ?>"><?= e($k) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="hostname"><?= e(t('product.hostname')) ?></label>
          <input id="hostname" type="text" name="hostname" maxlength="40" pattern="[A-Za-z0-9-]+" placeholder="web01" autocapitalize="none" spellcheck="false" value="<?= e(preg_replace('/[^A-Za-z0-9-]/', '', (string)($_GET['hostname'] ?? ''))) ?>">
        </div>
      <?php endif; ?>

      <div class="total-line">
        <span class="muted" data-total-note><?= e(t('product.first_month')) ?></span>
        <b data-total><?= e(money($monthly + (float)$p['setup_fee'])) ?></b>
      </div>
      <p class="hint" style="margin:-8px 0 14px"><?= e(t('price.net_note')) ?><?php if ((float)$p['setup_fee'] > 0): ?> <?= e(t('product.setup_incl', ['fee' => money($p['setup_fee'])])) ?><?php endif; ?></p>
      <button class="btn block" type="submit"><?= e(t('product.add')) ?></button>
    </form>
  </div>
</div>
