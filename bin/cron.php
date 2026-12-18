<?php
declare(strict_types=1);
/**
 * Run daily, e.g.  17 3 * * *  php /var/www/hostingshop/bin/cron.php
 *  0. checks running domain transfers and activates the finished ones,
 *  1. creates renewal invoices 14 days before a service is due,
 *  2. reminds on the due date,
 *  3. suspends hosting / VMs / trunks that are 7 days overdue (domains are never suspended).
 */
define('ROOT', dirname(__DIR__));
require ROOT . '/app/bootstrap.php';

use App\Core\{Config, DB};
use App\Services\{Notify, Orders};
use App\Services\Provisioning\Provisioning;

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}
Config::load();
date_default_timezone_set((string)Config::get('app.timezone', 'Europe/Vienna'));

$today = date('Y-m-d');
$soon = date('Y-m-d', strtotime('+14 days'));
$grace = date('Y-m-d', strtotime('-7 days'));
$created = $suspended = $transfers = 0;

// 0. running domain transfers
foreach (DB::all("SELECT id FROM services WHERE status = 'transferring'") as $row) {
    if (Provisioning::checkTransfer((int)$row['id']) === 'completed') {
        $transfers++;
    }
}

// 1. renewal invoices
$due = DB::all("SELECT id FROM services WHERE status = 'active' AND next_due IS NOT NULL AND next_due <= ?", [$soon]);
foreach ($due as $row) {
    $s = Provisioning::load((int)$row['id']);
    $open = DB::val(
        "SELECT COUNT(*) FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.kind = 'renewal' AND o.status = 'pending' AND i.service_id = ?",
        [$s['id']]
    );
    if ($open) {
        continue;
    }
    $user = DB::one('SELECT * FROM users WHERE id = ?', [$s['user_id']]);
    $oid = Orders::createRenewal($s, $user);
    if ($oid) {
        $o = Orders::find($oid);
        Notify::user($user, 'renewal_due', [
            'service' => $s['label'], 'date' => $s['next_due'], 'number' => $o['number'],
            'url' => Config::get('app.url') . '/' . $user['lang'] . '/account/orders/' . $oid,
        ]);
        $created++;
    }
}

// 3. suspend overdue
$overdue = DB::all(
    "SELECT s.id FROM services s WHERE s.status = 'active' AND s.type != 'domain' AND s.next_due < ?
     AND EXISTS (SELECT 1 FROM order_items i JOIN orders o ON o.id = i.order_id WHERE i.service_id = s.id AND o.kind = 'renewal' AND o.status = 'pending')",
    [$grace]
);
foreach ($overdue as $row) {
    if (Provisioning::action((int)$row['id'], 'suspend')) {
        $suspended++;
    }
}

echo "[$today] transfers completed: $transfers, renewal orders: $created, suspended: $suspended\n";
