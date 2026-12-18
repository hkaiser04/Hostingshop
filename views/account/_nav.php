<nav class="subnav" aria-label="<?= e(t('nav.account')) ?>">
  <a href="<?= e(url('account')) ?>"<?= ($GLOBALS['__path'] ?? '') === '/account' ? ' aria-current="page"' : '' ?>><?= e(t('account.services')) ?></a>
  <a href="<?= e(url('account/orders')) ?>"<?= is_active('/account/orders') ?>><?= e(t('account.orders')) ?></a>
  <a href="<?= e(url('account/profile')) ?>"<?= is_active('/account/profile') ?>><?= e(t('account.profile')) ?></a>
  <a href="<?= e(url('account/security')) ?>"<?= is_active('/account/security') ?>><?= e(t('account.security')) ?></a>
  <form class="inline" method="post" action="<?= e(url('logout')) ?>" style="margin-left:auto"><?= csrf_field() ?><button class="linkbtn" style="padding:10px 14px" type="submit"><?= e(t('auth.logout')) ?></button></form>
</nav>
