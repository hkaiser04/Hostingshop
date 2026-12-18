<?php
declare(strict_types=1);
/**
 * Usage: php bin/install.php [--admin=mail@example.com] [--password=secret] [--no-demo] [--url=https://shop.example.com]
 * Creates config/config.php (with a fresh secret), the database schema, an admin user and demo products.
 */
define('ROOT', dirname(__DIR__));
require ROOT . '/app/bootstrap.php';

use App\Core\{Config, DB, Schema};

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
$opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/', $a, $m)) {
        $opt[$m[1]] = $m[2] ?? true;
    }
}

$cfgFile = ROOT . '/config/config.php';
if (!is_file($cfgFile)) {
    $sample = file_get_contents(ROOT . '/config/config.sample.php');
    $sample = str_replace('CHANGE_ME_SECRET', bin2hex(random_bytes(32)), $sample);
    if (!empty($opt['url'])) {
        $sample = str_replace("'http://localhost:8080'", var_export(rtrim((string)$opt['url'], '/'), true), $sample);
    }
    file_put_contents($cfgFile, $sample);
    chmod($cfgFile, 0640);
    echo "Created config/config.php (edit it to add ISPConfig, Proxmox, registrar and payment credentials)\n";
}

Config::load();
@mkdir(ROOT . '/storage', 0775, true);
Schema::install();
echo "Database schema ready\n";

$email = strtolower((string)($opt['admin'] ?? 'admin@example.com'));
if (!DB::val('SELECT 1 FROM users WHERE email = ?', [$email])) {
    $pw = is_string($opt['password'] ?? null) ? $opt['password'] : App\Core\Crypto::password(16);
    DB::insert('users', [
        'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'name' => 'Administrator',
        'country' => Config::get('app.home_country', 'AT'), 'role' => 'admin', 'lang' => 'de',
    ]);
    echo "Admin user: $email\nPassword:   $pw\n";
}

if (!isset($opt['no-demo']) && !DB::val('SELECT COUNT(*) FROM products')) {
    require ROOT . '/bin/seed.php';
    echo "Demo products and TLD prices created\n";
}
echo "Done. Start locally with: php -S localhost:8080 -t public public/router.php\n";
