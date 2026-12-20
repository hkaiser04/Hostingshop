<?php $mail = (string)(cfg('company.email') ?? ''); ?>
<section class="h-cta">
  <div class="wrap h-cta-in">
    <div><h2><?= e(t('home.cta.title')) ?></h2><p><?= e(t('home.cta.text')) ?></p></div>
    <?php if ($mail !== ''): ?><a class="btn" href="mailto:<?= e($mail) ?>"><?= e(t('home.cta.button')) ?></a><?php endif; ?>
  </div>
</section>
