<?php /** Design A: Rack. Variables come from home.php. */ ?>
<div class="home home-rack">
<section class="h-hero">
  <div class="wrap h-hero-grid">
    <div>
      <h1><?= e(t('home.rack.h1')) ?></h1>
      <p class="h-lead"><?= e(t('home.rack.lead')) ?></p>
      <?php $sid = 'rack'; $submit = 'home.search_btn'; $tldnote = true; require __DIR__ . '/_search.php'; ?>
    </div>
    <ul class="h-rackstatus" aria-hidden="true">
      <li><i class="led"></i><span class="k"><?= e(t('home.rack.web')) ?></span><span class="v">web-0142 <?= e(t('home.rack.created')) ?></span></li>
      <li><i class="led"></i><span class="k"><?= e(t('home.rack.vm')) ?></span><span class="v">vm-2231 <?= e(t('home.rack.running')) ?></span></li>
      <li><i class="led"></i><span class="k"><?= e(t('home.rack.sip')) ?></span><span class="v">trunk-0087 <?= e(t('home.voip.registered')) ?></span></li>
      <li><i class="led amber"></i><span class="k">.at</span><span class="v">example.at <?= e(t('home.rack.transfer')) ?></span></li>
    </ul>
  </div>
</section>
<?php
$farb = false; require __DIR__ . '/_tiles.php';
$h_title = t('nav.hosting'); $h_sub = t('home.hosting.sub', ['pct' => $pct]); require __DIR__ . '/_hosting.php';
require __DIR__ . '/_vm_table.php';
require __DIR__ . '/_benefits.php';
require __DIR__ . '/_cta.php';
?>
</div>
