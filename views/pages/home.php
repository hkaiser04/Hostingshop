<?php /** @var array $from @var array $tlds */ ?>
<section class="hero">
  <div class="wrap">
    <h1><?= e(t('home.h1')) ?></h1>
    <p class="lead"><?= e(t('home.lead')) ?></p>
    <form class="search" action="<?= e(url('domains')) ?>" method="get" role="search">
      <label class="sr" for="home-q"><?= e(t('domain.search_label')) ?></label>
      <input id="home-q" type="search" name="q" placeholder="<?= e(t('domain.placeholder')) ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required>
      <button class="btn" type="submit"><?= e(t('domain.search')) ?></button>
    </form>
    <?php if ($tlds): ?>
      <p class="chips">
        <?php foreach ($tlds as $d): ?><span><b>.<?= e($d['tld']) ?></b> <?= e(money($d['price_register'])) ?></span><?php endforeach; ?>
      </p>
    <?php endif; ?>

    <div class="rack">
      <?php foreach (['hosting', 'vm', 'voip'] as $type): ?>
        <a class="unit" href="<?= e(url('shop/' . $type)) ?>">
          <span class="led" aria-hidden="true"></span>
          <span><h3><?= e(t('nav.' . $type)) ?></h3><p><?= e(t('home.unit.' . $type)) ?></p></span>
          <?php if ($from[$type] !== null): ?><span class="from"><?= e(t('home.from')) ?><b><?= e(money($from[$type])) ?></b><?= e(t('period.per_month')) ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
      <a class="unit" href="<?= e(url('domains')) ?>">
        <span class="led" aria-hidden="true"></span>
        <span><h3><?= e(t('nav.domains')) ?></h3><p><?= e(t('home.unit.domains')) ?></p></span>
        <?php if ($tlds): ?><span class="from"><?= e(t('home.from')) ?><b><?= e(money(min(array_column($tlds, 'price_register')))) ?></b><?= e(t('period.per_year')) ?></span><?php endif; ?>
      </a>
    </div>
    <p class="hint"><?= e(t('price.net_note')) ?></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <h2><?= e(t('home.how')) ?></h2>
    <div class="points">
      <div><h3><?= e(t('home.p1.h')) ?></h3><p><?= e(t('home.p1.t')) ?></p></div>
      <div><h3><?= e(t('home.p2.h')) ?></h3><p><?= e(t('home.p2.t')) ?></p></div>
      <div><h3><?= e(t('home.p3.h')) ?></h3><p><?= e(t('home.p3.t')) ?></p></div>
    </div>
  </div>
</section>
