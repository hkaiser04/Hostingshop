<nav class="subnav" aria-label="Admin">
  <?php foreach (['' => 'dashboard', 'orders' => 'orders', 'services' => 'services', 'products' => 'products', 'tlds' => 'tlds', 'users' => 'users', 'settings' => 'settings', 'log' => 'log'] as $path => $key): ?>
    <a href="<?= e(url('admin' . ($path ? '/' . $path : ''))) ?>"<?= $path === '' ? (($GLOBALS['__path'] ?? '') === '/admin' ? ' aria-current="page"' : '') : is_active('/admin/' . $path) ?>><?= e(t('admin.' . $key)) ?></a>
  <?php endforeach; ?>
</nav>
