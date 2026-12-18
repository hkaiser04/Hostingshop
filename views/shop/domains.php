<?php /** @var array $tlds @var string $q */
$txt = [
    'checking' => t('domain.checking'), 'taken' => t('domain.taken_short'), 'error' => t('domain.error'),
    'unknown' => t('domain.unknown'), 'whois' => t('whois.lookup_link'), 'transfer' => t('domain.transfer_link'), 'add' => t('domain.add'), 'perYear' => t('period.per_year'),
];
?>
<div class="wrap">
  <div class="page-head">
    <h1><?= e(t('nav.domains')) ?></h1>
    <p><?= e(t('domain.intro')) ?></p>
  </div>

  <div id="domain-search" data-tlds="<?= e(json_encode(array_column(array_slice($tlds, 0, 8), 'tld'))) ?>"
       data-add="<?= e(url('cart/add')) ?>" data-whois="<?= e(url('whois')) ?>" data-transfer="<?= e(url('transfer')) ?>" data-txt="<?= e(json_encode($txt, JSON_UNESCAPED_UNICODE)) ?>">
    <form class="search" method="get" action="<?= e(url('domains')) ?>" role="search" style="max-width:720px">
      <label class="sr" for="q"><?= e(t('domain.search_label')) ?></label>
      <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('domain.placeholder')) ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required>
      <button class="btn" type="submit"><?= e(t('domain.search')) ?></button>
    </form>
    <div id="results" class="results" aria-live="polite"></div>
    <p class="hint"><a href="<?= e(url('whois')) ?>"><?= e(t('whois.link_text')) ?></a> · <a href="<?= e(url('transfer')) ?>"><?= e(t('domain.transfer_text')) ?></a></p>
    <noscript>
      <p class="hint"><?= e(t('domain.noscript')) ?></p>
    </noscript>
  </div>

  <h2 style="margin-top:48px"><?= e(t('domain.prices')) ?></h2>
  <div class="tablewrap" style="margin-top:16px">
    <table class="table">
      <thead><tr><th><?= e(t('domain.tld')) ?></th><th class="num"><?= e(t('domain.register')) ?></th><th class="num"><?= e(t('domain.transfer')) ?></th><th class="num"><?= e(t('domain.renew')) ?></th></tr></thead>
      <tbody>
        <?php foreach ($tlds as $d): ?>
          <tr><td class="mono">.<?= e($d['tld']) ?></td><td class="num"><?= e(money($d['price_register'])) ?></td><td class="num"><?= e(money($d['price_transfer'])) ?></td><td class="num"><?= e(money($d['price_renew'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="hint"><?= e(t('price.net_note')) ?></p>
</div>
