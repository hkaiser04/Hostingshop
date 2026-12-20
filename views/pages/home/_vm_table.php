<?php /** @var array $vms */ $feat = featured_of($vms); ?>
<section class="h-section h-alt" id="vm">
  <div class="wrap">
    <header class="h-head"><div><h2><?= e(t('nav.vm')) ?></h2><p class="h-sub"><?= e(t('home.vm.sub')) ?></p></div></header>
    <div class="h-tablewrap">
      <table class="h-table">
        <thead><tr>
          <th scope="col"><?= e(t('home.vm.col_plan')) ?></th><th scope="col"><?= e(t('spec.cores')) ?></th><th scope="col"><?= e(t('spec.ram_mb')) ?></th><th scope="col"><?= e(t('spec.disk_gb')) ?></th>
          <th scope="col" class="num"><?= e(t('home.vm.col_price')) ?></th><th scope="col"><span class="sr"><?= e(t('home.order')) ?></span></th>
        </tr></thead>
        <tbody>
        <?php foreach ($vms as $p): $s = \App\Services\Catalog::specs($p); ?>
          <tr<?= $feat && $p['id'] === $feat['id'] ? ' class="is-popular"' : '' ?>>
            <th scope="row"><?= e(tr($p['name'])) ?></th>
            <td><?= e(spec_val('cores', $s['cores'] ?? 0)) ?></td>
            <td><?= e(spec_val('ram_mb', $s['ram_mb'] ?? 0)) ?></td>
            <td><?= e(spec_val('disk_gb', $s['disk_gb'] ?? 0)) ?></td>
            <td class="num"><?= e(money($p['price_monthly'])) ?> <small><?= e(t('home.per_month_short')) ?></small></td>
            <td class="num"><a class="btn ghost small" href="<?= e(url('shop/vm/' . $p['slug'])) ?>"><?= e(t('home.order')) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
