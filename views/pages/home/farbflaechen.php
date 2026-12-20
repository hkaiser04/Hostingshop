<div class="home home-farb">
<section class="h-hero">
  <div class="wrap">
    <div class="h-hero-copy">
      <h1><?= e(t('home.farb.h1')) ?></h1>
      <p class="h-lead"><?= e(t('home.farb.lead')) ?></p>
      <?php $sid = 'farb'; $submit = 'home.search_btn'; $tldnote = false; require __DIR__ . '/_search.php'; ?>
    </div>
  </div>
</section>
<?php
$farb = true; require __DIR__ . '/_tiles.php';
$h_title = t('home.hosting.title_f'); $h_sub = t('home.hosting.sub', ['pct' => $pct]); require __DIR__ . '/_hosting.php';
?>
<section class="h-section" id="vm">
  <div class="wrap h-duo">
    <div class="h-panel c-mint">
      <h2><?= e(t('nav.vm')) ?></h2>
      <p class="h-sub"><?= e(t('home.vm.sub')) ?></p>
      <ul class="h-rows">
        <?php foreach ($vms as $p): $s = \App\Services\Catalog::specs($p); ?>
          <li><a href="<?= e(url('shop/vm/' . $p['slug'])) ?>">
            <b><?= e(tr($p['name'])) ?></b>
            <span class="spec"><?= e(spec_val('cores', $s['cores'] ?? 0)) ?> vCPU · <?= e(spec_val('ram_mb', $s['ram_mb'] ?? 0)) ?> · <?= e(spec_val('disk_gb', $s['disk_gb'] ?? 0)) ?></span>
            <span class="amt"><?= e(money($p['price_monthly'])) ?></span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="h-panel c-sun" id="voip">
      <h2><?= e(t('nav.voip')) ?></h2>
      <p class="h-sub"><?= e(t('home.voip.text_f')) ?></p>
      <ul class="h-rows">
        <?php foreach ($trunks as $p): $n = (int)(\App\Services\Catalog::specs($p)['channels'] ?? 0); ?>
          <li><a href="<?= e(url('shop/voip/' . $p['slug'])) ?>">
            <b><?= e(t('home.voip.channels', ['n' => $n])) ?></b>
            <span class="spec"><?= e(t('home.voip.calls', ['n' => $n])) ?></span>
            <span class="amt"><?= e(money($p['price_monthly'])) ?></span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
<?php require __DIR__ . '/_steps.php'; ?>
</div>
