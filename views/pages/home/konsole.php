<?php $feat = featured_of($vms); ?>
<div class="home home-konsole">
<section class="h-hero">
  <div class="wrap h-hero-grid">
    <div>
      <h1><?= e(t('home.konsole.h1')) ?></h1>
      <p class="h-lead"><?= e(t('home.konsole.lead')) ?></p>
      <p class="h-cta-row">
        <a class="btn" href="#cfg"><?= e(t('home.konsole.cta')) ?></a>
        <a class="btn ghost" href="#hosting"><?= e(t('home.konsole.cta2')) ?></a>
      </p>
    </div>
    <?php if ($vms && $feat): ?>
    <form class="h-cfg" id="cfg" method="post" action="<?= e(url('cart/add')) ?>" data-configurator>
      <?= csrf_field() ?>
      <input type="hidden" name="type" value="vm">
      <input type="hidden" name="period" value="monthly">
      <p class="h-cfg-title"><span class="dots" aria-hidden="true"><i></i><i></i><i></i></span> <?= e(t('cfg.title')) ?></p>
      <fieldset class="h-sizes">
        <legend><?= e(t('cfg.size')) ?></legend>
        <?php foreach ($vms as $p): $s = \App\Services\Catalog::specs($p); $on = $p['id'] === $feat['id']; ?>
          <label class="h-size">
            <input type="radio" name="product_id" value="<?= (int)$p['id'] ?>" data-price="<?= e(money($p['price_monthly'])) ?>"<?= $on ? ' checked' : '' ?>>
            <b><?= e(tr($p['name'])) ?></b>
            <span><?= e(spec_val('cores', $s['cores'] ?? 0)) ?> vCPU · <?= e(spec_val('ram_mb', $s['ram_mb'] ?? 0)) ?> · <?= e(spec_val('disk_gb', $s['disk_gb'] ?? 0)) ?></span>
          </label>
        <?php endforeach; ?>
      </fieldset>
      <?php if ($os): ?>
      <fieldset class="h-chips">
        <legend><?= e(t('cfg.os')) ?></legend>
        <?php foreach ($os as $i => $k): ?>
          <label><input type="radio" name="os" value="<?= e($k) ?>"<?= $i === 0 ? ' checked' : '' ?> required><span><?= e($k) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <?php endif; ?>
      <div class="field">
        <label for="cfg-host"><?= e(t('cfg.hostname')) ?></label>
        <input id="cfg-host" class="mono" type="text" name="hostname" value="srv01" maxlength="40" pattern="[A-Za-z0-9\-]+" autocomplete="off" autocapitalize="none" spellcheck="false">
      </div>
      <div class="h-cfg-foot">
        <p class="h-cfg-price"><b data-cfg-price><?= e(money($feat['price_monthly'])) ?></b> <span><?= e(t('cfg.per_month')) ?></span></p>
        <button class="btn" type="submit"><?= e(t('cfg.order')) ?></button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</section>

<section class="h-domainbar" id="domains">
  <div class="wrap h-domainbar-in">
    <div><h2><?= e(t('home.find')) ?></h2><p><?= e(t('home.find_text')) ?> <small><?= e(t('home.transfer_note')) ?></small></p></div>
    <div><?php $sid = 'bar'; $submit = 'home.search_short'; $tldnote = false; $tlds_keep = $tlds; $tlds = []; require __DIR__ . '/_search.php'; $tlds = $tlds_keep; ?></div>
  </div>
</section>
<?php
$h_title = t('nav.hosting'); $h_sub = t('home.hosting.sub_k'); require __DIR__ . '/_hosting.php';
$first = $trunks[0] ?? null; $featT = featured_of($trunks);
?>
<section class="h-section h-alt" id="voip">
  <div class="wrap h-voip">
    <div>
      <h2><?= e(t('nav.voip')) ?></h2>
      <p class="h-sub"><?= e(t('home.voip.text')) ?></p>
      <ul class="h-trunks">
        <?php foreach ($trunks as $p): $n = (int)(\App\Services\Catalog::specs($p)['channels'] ?? 0); ?>
          <li<?= $featT && $p['id'] === $featT['id'] ? ' class="is-popular"' : '' ?>><a href="<?= e(url('shop/voip/' . $p['slug'])) ?>">
            <b><?= e(t('home.voip.channels', ['n' => $n])) ?></b><span><?= e(money($p['price_monthly'])) ?> <?= e(t('home.per_month_short')) ?></span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <?php $host = (string)parse_url((string)cfg('app.url'), PHP_URL_HOST) ?: 'example.at'; ?>
    <pre class="h-code" aria-hidden="true"><code><span class="c"><?= e(t('home.voip.code_comment')) ?></span>
[trunk-0087]
type=registration
server_uri=sip:sip.<?= e($host) ?>

client_uri=sip:trunk-0087@<?= e($host) ?>

codecs=g711,g722
<span class="ok">● <?= e(t('home.voip.registered')) ?></span></code></pre>
  </div>
</section>
<?php require __DIR__ . '/_benefits.php'; ?>
</div>
