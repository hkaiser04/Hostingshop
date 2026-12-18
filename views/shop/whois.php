<?php
/** @var string $q @var ?string $domain @var ?array $result @var ?string $error @var ?array $tldPrice @var bool $endingSold
 *  @var array $hosting @var array $vms @var string $host */
$free = $result && ($result['registered'] ?? null) === false;
$registered = $result && ($result['registered'] ?? null) === true;
$failed = $result && !empty($result['error']);
$canRegister = $free && $endingSold;
$fmt = static fn(?string $d) => $d ? (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? date(lang() === 'de' ? 'd.m.Y' : 'Y-m-d', strtotime($d)) : $d) : '–';
?>
<div class="wrap">
  <div class="page-head">
    <h1><?= e(t('whois.title')) ?></h1>
    <p><?= e(t('whois.intro')) ?></p>
  </div>

  <form class="search" method="get" action="<?= e(url('whois')) ?>" role="search" style="max-width:720px">
    <label class="sr" for="q"><?= e(t('whois.label')) ?></label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('whois.placeholder')) ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required>
    <button class="btn" type="submit"><?= e(t('whois.search')) ?></button>
  </form>

  <?php if ($error): ?>
    <div class="flash error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <?php if ($result): ?>
    <section class="box stack" style="margin-top:28px" aria-live="polite">
      <div class="row between">
        <h2 class="mono" style="font-size:1.4rem;overflow-wrap:anywhere"><?= e($domain) ?></h2>
        <?php if ($failed): ?><span class="badge"><i></i><?= e(t('whois.state.unknown')) ?></span>
        <?php elseif ($free): ?><span class="badge s-active"><i></i><?= e(t('whois.state.free')) ?></span>
        <?php elseif ($registered): ?><span class="badge s-pending"><i></i><?= e(t('whois.state.registered')) ?></span>
        <?php else: ?><span class="badge"><i></i><?= e(t('whois.state.unknown')) ?></span><?php endif; ?>
      </div>

      <?php if ($failed): ?>
        <p><?= e(t('whois.error')) ?></p>
      <?php elseif ($free): ?>
        <p><?= e(t('whois.free_text')) ?></p>
      <?php elseif (!$registered): ?>
        <p><?= e(t('whois.unknown_text')) ?></p>
      <?php else: ?>
        <dl class="kv">
          <dt><?= e(t('whois.registrar')) ?></dt><dd><?= e($result['registrar'] ?: '–') ?></dd>
          <?php if (!empty($result['registrant'])): ?><dt><?= e(t('whois.registrant')) ?></dt><dd><?= e($result['registrant']) ?></dd><?php endif; ?>
          <dt><?= e(t('whois.created')) ?></dt><dd><?= e($fmt($result['created'] ?? null)) ?></dd>
          <dt><?= e(t('whois.expires')) ?></dt><dd><?= e($fmt($result['expires'] ?? null)) ?></dd>
          <dt><?= e(t('whois.updated')) ?></dt><dd><?= e($fmt($result['updated'] ?? null)) ?></dd>
          <dt><?= e(t('whois.status')) ?></dt><dd class="mono"><?= e($result['status'] ? implode(', ', $result['status']) : '–') ?></dd>
          <dt><?= e(t('whois.nameservers')) ?></dt><dd class="mono"><?= $result['nameservers'] ? e(implode("\n", $result['nameservers'])) : '–' ?></dd>
        </dl>
        <p class="hint"><?= e(t('whois.privacy_note')) ?></p>
      <?php endif; ?>

      <?php if (!$failed): ?>
        <p class="hint">
          <?= e(($result['source'] ?? '') === 'rdap' ? t('whois.source.rdap') : t('whois.source.whois', ['server' => (string)($result['server'] ?? '')])) ?>
          <?php if (!empty($result['cached'])): ?> · <?= e(t('whois.cached')) ?><?php endif; ?>
        </p>
        <?php if (($result['source'] ?? '') === 'whois' && !empty($result['raw'])): ?>
          <details><summary class="linkbtn" style="display:inline"><?= e(t('whois.raw')) ?></summary><pre class="mono" style="white-space:pre-wrap;overflow-wrap:anywhere;margin:12px 0 0"><?= e($result['raw']) ?></pre></details>
        <?php endif; ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if ($domain && !$error): ?>
    <section class="box stack" style="margin-top:20px">
      <h2><?= e(t('whois.use_title')) ?></h2>

      <?php if ($canRegister): ?>
        <form method="post" action="<?= e(url('cart/add')) ?>" class="row between">
          <?= csrf_field() ?>
          <input type="hidden" name="type" value="domain"><input type="hidden" name="domain" value="<?= e($domain) ?>"><input type="hidden" name="years" value="1">
          <span><b><?= e(t('whois.register')) ?></b><br><span class="muted"><?= e(t('whois.register_price', ['domain' => $domain, 'price' => money($tldPrice['price_register'])])) ?></span></span>
          <button class="btn" type="submit"><?= e(t('whois.register')) ?></button>
        </form>
      <?php elseif ($free): ?>
        <p class="muted"><?= e(t('whois.not_sold', ['tld' => substr($domain, (int)strrpos($domain, '.') + 1)])) ?></p>
      <?php endif; ?>

      <?php if ($registered && $endingSold): ?>
        <div class="row between">
          <span><b><?= e(t('whois.transfer')) ?></b><br><span class="muted"><?= e(t('whois.transfer_price', ['domain' => $domain, 'price' => money($tldPrice['price_transfer'])])) ?></span></span>
          <a class="btn" href="<?= e(url('transfer', ['domain' => $domain])) ?>"><?= e(t('whois.transfer')) ?></a>
        </div>
      <?php endif; ?>

      <?php if ($hosting): ?>
        <h3 style="margin-top:8px"><?= e(t('whois.hosting', ['domain' => $domain])) ?></h3>
        <p class="muted"><?= e($canRegister ? t('whois.hosting_free') : ($registered ? t('whois.hosting_taken') : t('whois.hosting_any'))) ?></p>
        <div class="tablewrap"><table class="table"><tbody>
          <?php foreach ($hosting as $p): ?>
            <tr>
              <td><b><?= e(tr($p['name'])) ?></b></td>
              <td class="num"><?= e(money($p['price_monthly'])) ?> <span class="muted"><?= e(t('period.per_month')) ?></span></td>
              <td class="num">
                <form class="inline" method="post" action="<?= e(url('cart/add')) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="type" value="hosting"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                  <input type="hidden" name="period" value="monthly"><input type="hidden" name="domain" value="<?= e($domain) ?>">
                  <?php if ($canRegister): ?><input type="hidden" name="register_domain" value="1"><?php endif; ?>
                  <button class="btn small" type="submit"><?= e($canRegister ? t('whois.add_domain_hosting') : t('whois.add_hosting')) ?></button>
                </form>
                <a class="btn small ghost" href="<?= e(url('shop/hosting/' . $p['slug'], ['domain' => $domain] + ($canRegister ? ['register' => 1] : []))) ?>"><?= e(t('whois.configure')) ?></a>
                <?php if ($registered && $endingSold): ?><a class="btn small ghost" href="<?= e(url('shop/hosting/' . $p['slug'], ['domain' => $domain, 'transfer' => 1])) ?>"><?= e(t('whois.hosting_transfer')) ?></a><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>

      <?php if ($vms && $host !== ''): ?>
        <h3 style="margin-top:8px"><?= e(t('whois.vm', ['host' => $host])) ?></h3>
        <p class="muted"><?= e(t('whois.vm_note')) ?></p>
        <div class="tablewrap"><table class="table"><tbody>
          <?php foreach ($vms as $p): ?>
            <tr>
              <td><b><?= e(tr($p['name'])) ?></b></td>
              <td class="num"><?= e(money($p['price_monthly'])) ?> <span class="muted"><?= e(t('period.per_month')) ?></span></td>
              <td class="num"><a class="btn small ghost" href="<?= e(url('shop/vm/' . $p['slug'], ['hostname' => $host])) ?>"><?= e(t('whois.choose')) ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </section>
  <?php endif; ?>
  <p class="hint" style="margin-top:20px"><a href="<?= e(url('domains')) ?>"><?= e(t('whois.to_domains')) ?></a></p>
</div>
