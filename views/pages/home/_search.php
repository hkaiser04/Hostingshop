<?php
/** @var string $sid  id prefix  @var string $submit  lang key of the button */
$tabs = [
    ['register', 'domains', 'q'],
    ['transfer', 'transfer', 'domain'],
    ['whois', 'whois', 'q'],
];
?>
<form class="h-search" action="<?= e(url('domains')) ?>" method="get" role="search" data-domain-search>
  <div class="h-tabs">
    <?php foreach ($tabs as $i => [$key, $path, $param]): ?>
      <a href="<?= e(url($path)) ?>" data-target="<?= e(url($path)) ?>" data-param="<?= e($param) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><?= e(t('home.tab.' . $key)) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="h-field">
    <label class="sr" for="<?= e($sid) ?>-q"><?= e(t('domain.search_label')) ?></label>
    <input id="<?= e($sid) ?>-q" type="text" name="q" inputmode="url" placeholder="<?= e(t('domain.placeholder')) ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required>
    <button class="btn" type="submit"><?= e(t($submit)) ?></button>
  </div>
</form>
<?php if ($tlds): ?>
  <p class="h-tlds">
    <?php foreach (array_slice($tlds, 0, 5) as $d): ?><span><b>.<?= e($d['tld']) ?></b> <?= e(money($d['price_register'])) ?></span><?php endforeach; ?>
    <?php if (!empty($tldnote)): ?><small><?= e(t('home.price_note')) ?></small><?php endif; ?>
  </p>
<?php endif; ?>
