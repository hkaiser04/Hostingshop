<?php
/** @var string $content @var string $pageTitle @var ?array $user @var int $cartCount */
use App\Core\{Config, I18n, Session};
use App\Services\Settings;

$app = (string)Config::get('app.name');
$co = (array)Config::get('company', []);
$title = $pageTitle !== '' ? $pageTitle . ' · ' . $app : $app . ' · ' . t('site.tagline');
$flashes = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$base = rtrim((string)Config::get('app.url'), '/');
$design = Settings::design();
?><!doctype html>
<html lang="<?= e(lang()) ?>" data-design="<?= e($design) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(t('site.description')) ?>">
<meta name="csrf" content="<?= e(Session::csrf()) ?>">
<meta name="theme-color" content="#0f5c66">
<?php foreach (I18n::langs() as $l): ?>
<link rel="alternate" hreflang="<?= e($l) ?>" href="<?= e($base . other_lang_url($l)) ?>">
<?php endforeach; ?>
<link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<?php if (($GLOBALS['__path'] ?? '') === '/'): ?><link rel="stylesheet" href="<?= e(asset('css/home.css')) ?>">
<?php endif; ?><link rel="stylesheet" href="<?= e(asset('css/design-' . $design . '.css')) ?>">
</head>
<body>
<a class="skip" href="#main"><?= e(t('site.skip')) ?></a>
<header class="site-header">
  <div class="wrap bar">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($app) ?>">
      <svg viewBox="0 0 28 28" aria-hidden="true"><rect width="28" height="28" rx="6" fill="#0f5c66"/><path d="M6 20V8l8 12V8M18 8v12" stroke="#fff" stroke-width="2.4" fill="none" stroke-linejoin="round" stroke-linecap="square"/><circle cx="22" cy="8" r="2.2" fill="#f5c400"/></svg>
      <?= e($app) ?>
    </a>
    <nav class="nav" aria-label="<?= e(t('site.nav')) ?>">
      <a href="<?= e(url('shop/hosting')) ?>"<?= is_active('/shop/hosting') ?>><?= e(t('nav.hosting')) ?></a>
      <a href="<?= e(url('shop/vm')) ?>"<?= is_active('/shop/vm') ?>><?= e(t('nav.vm')) ?></a>
      <a href="<?= e(url('shop/voip')) ?>"<?= is_active('/shop/voip') ?>><?= e(t('nav.voip')) ?></a>
      <a href="<?= e(url('domains')) ?>"<?= is_active('/domains') ?>><?= e(t('nav.domains')) ?></a>
    </nav>
    <div class="tools">
      <div class="lang" role="group" aria-label="<?= e(t('site.language')) ?>">
        <?php foreach (I18n::langs() as $l): ?>
          <?php if ($l === lang()): ?><b lang="<?= e($l) ?>" aria-current="true"><?= e(strtoupper($l)) ?></b>
          <?php else: ?><a lang="<?= e($l) ?>" hreflang="<?= e($l) ?>" href="<?= e(other_lang_url($l)) ?>"><?= e(strtoupper($l)) ?></a><?php endif; ?>
        <?php endforeach; ?>
      </div>
      <a class="t" href="<?= e(url('cart')) ?>"><?= e(t('nav.cart')) ?><?php if ($cartCount): ?><span class="cartn"><?= (int)$cartCount ?></span><?php endif; ?></a>
      <?php if ($user): ?>
        <?php if (($user['role'] ?? '') === 'admin'): ?><a class="t desk" href="<?= e(url('admin')) ?>"><?= e(t('nav.admin')) ?></a><?php endif; ?>
        <a class="t desk" href="<?= e(url('account')) ?>"><?= e(t('nav.account')) ?></a>
      <?php else: ?>
        <a class="t desk" href="<?= e(url('login')) ?>"><?= e(t('auth.login')) ?></a>
        <a class="btn small desk-btn" href="<?= e(url('register')) ?>"><?= e(t('auth.register')) ?></a>
      <?php endif; ?>
      <details class="menu">
        <summary><?= e(t('site.menu')) ?></summary>
        <nav>
          <a href="<?= e(url('shop/hosting')) ?>"><?= e(t('nav.hosting')) ?></a>
          <a href="<?= e(url('shop/vm')) ?>"><?= e(t('nav.vm')) ?></a>
          <a href="<?= e(url('shop/voip')) ?>"><?= e(t('nav.voip')) ?></a>
          <a href="<?= e(url('domains')) ?>"><?= e(t('nav.domains')) ?></a>
          <?php if ($user): ?>
            <a href="<?= e(url('account')) ?>"><?= e(t('nav.account')) ?></a>
            <?php if (($user['role'] ?? '') === 'admin'): ?><a href="<?= e(url('admin')) ?>"><?= e(t('nav.admin')) ?></a><?php endif; ?>
          <?php else: ?>
            <a href="<?= e(url('login')) ?>"><?= e(t('auth.login')) ?></a>
            <a href="<?= e(url('register')) ?>"><?= e(t('auth.register')) ?></a>
          <?php endif; ?>
        </nav>
      </details>
    </div>
  </div>
</header>

<main id="main">
  <?php if ($flashes): ?>
    <div class="wrap" role="status">
      <?php foreach ($flashes as $f): ?><div class="flash <?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?= $content ?>
</main>

<footer class="site-footer">
  <div class="wrap foot">
    <div>
      <h3><?= e($co['name'] ?? $app) ?></h3>
      <p><?= e($co['street'] ?? '') ?><br><?= e(trim(($co['zip'] ?? '') . ' ' . ($co['city'] ?? ''))) ?><br><?= e($co['email'] ?? '') ?></p>
    </div>
    <div>
      <h3><?= e(t('footer.products')) ?></h3>
      <ul>
        <li><a href="<?= e(url('shop/hosting')) ?>"><?= e(t('nav.hosting')) ?></a></li>
        <li><a href="<?= e(url('shop/vm')) ?>"><?= e(t('nav.vm')) ?></a></li>
        <li><a href="<?= e(url('shop/voip')) ?>"><?= e(t('nav.voip')) ?></a></li>
        <li><a href="<?= e(url('domains')) ?>"><?= e(t('nav.domains')) ?></a></li>
        <li><a href="<?= e(url('whois')) ?>"><?= e(t('nav.whois')) ?></a></li>
        <li><a href="<?= e(url('transfer')) ?>"><?= e(t('nav.transfer')) ?></a></li>
      </ul>
    </div>
    <div>
      <h3><?= e(t('footer.legal')) ?></h3>
      <ul>
        <li><a href="<?= e(url('page/imprint')) ?>"><?= e(t('legal.imprint')) ?></a></li>
        <li><a href="<?= e(url('page/privacy')) ?>"><?= e(t('legal.privacy')) ?></a></li>
        <li><a href="<?= e(url('page/terms')) ?>"><?= e(t('legal.terms')) ?></a></li>
      </ul>
    </div>
    <p class="fine">© <?= date('Y') ?> <?= e($co['name'] ?? $app) ?> · <?= e(t('footer.vat_note')) ?></p>
  </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
