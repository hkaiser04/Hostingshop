<?php
/** @var bool $farb  four coloured category tiles */
$sfx = !empty($farb) ? '_f' : '';
$tiles = [
    ['hosting', 'c-sky', url('shop/hosting'), $from['hosting'], 'month'],
    ['vm', 'c-mint', url('shop/vm'), $from['vm'], 'month'],
    ['voip', 'c-sun', url('shop/voip'), $from['voip'], 'month'],
    ['domains', 'c-rose', url('domains'), $tlds ? min(array_column($tlds, 'price_register')) : null, 'year'],
];
?>
<section class="h-section h-tiles-sec">
  <div class="wrap">
    <ul class="h-tiles">
      <?php foreach ($tiles as [$k, $c, $href, $price, $per]):
        $txt = t($tileKey = 'home.tile.' . $k . (!empty($farb) && $k !== 'domains' ? '_f' : ''));
        $fromKey = 'home.from_' . $per . $sfx; ?>
        <li class="<?= e($c) ?>"><a href="<?= e($href) ?>">
          <h2><?= e(t('nav.' . $k)) ?></h2>
          <p><?= e($txt) ?></p>
          <?php if ($price !== null): ?><span class="h-meta"><?= e(t($fromKey, ['price' => money($price)])) ?></span><?php endif; ?>
        </a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
