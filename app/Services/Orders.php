<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, DB};
use App\Services\Provisioning\Provisioning;

final class Orders
{
    /** Create order, items and pending services from resolved cart lines. */
    public static function create(array $user, array $lines, string $method): int
    {
        $subtotal = Cart::subtotal($lines);
        $rate = Cart::vatRate($user);
        $vat = round($subtotal * $rate / 100, 2);
        $billing = array_intersect_key($user, array_flip(['name', 'company', 'street', 'zip', 'city', 'country', 'vat_id', 'email']));

        $pdo = DB::pdo();
        $pdo->beginTransaction();
        try {
            $orderId = DB::insert('orders', [
                'user_id' => $user['id'], 'kind' => 'new', 'status' => 'pending',
                'subtotal' => $subtotal, 'vat_rate' => $rate, 'vat_amount' => $vat, 'total' => round($subtotal + $vat, 2),
                'currency' => Config::get('app.currency', 'EUR'), 'payment_method' => $method,
                'billing' => json_encode($billing, JSON_UNESCAPED_UNICODE),
            ]);
            self::setNumber($orderId);
            foreach ($lines as $l) {
                $serviceId = DB::insert('services', [
                    'user_id' => $user['id'], 'order_id' => $orderId, 'type' => $l['type'], 'product_id' => $l['product_id'],
                    'label' => $l['title'], 'status' => 'pending', 'period' => $l['period'], 'years' => $l['years'],
                    'config' => json_encode($l['cfg'], JSON_UNESCAPED_UNICODE),
                ]);
                DB::insert('order_items', [
                    'order_id' => $orderId, 'type' => $l['type'], 'product_id' => $l['product_id'], 'tld' => $l['tld'],
                    'service_id' => $serviceId, 'title' => $l['title'], 'period' => $l['period'], 'years' => $l['years'],
                    'unit_net' => $l['unit_net'], 'setup_net' => $l['setup_net'], 'config' => json_encode($l['cfg'], JSON_UNESCAPED_UNICODE),
                ]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $order = self::find($orderId);
        Notify::user($user, 'order_received', [
            'number' => $order['number'], 'total' => self::fmt((float)$order['total']),
            'url' => Config::get('app.url') . '/' . $user['lang'] . '/account/orders/' . $orderId,
        ]);
        Notify::admin('New order ' . $order['number'], "Order {$order['number']} by {$user['email']}, total " . self::fmt((float)$order['total']) . ", payment: $method");
        return $orderId;
    }

    /** Renewal order for one service, due soon. */
    public static function createRenewal(array $service, array $user): ?int
    {
        if ($service['type'] === 'domain') {
            $t = Catalog::tld((string)(Catalog::splitDomain((string)($service['cfg']['domain'] ?? ''))[1] ?? ''));
            $unit = $t ? (float)$t['price_renew'] * (int)$service['years'] : null;
        } else {
            $p = Catalog::product((int)$service['product_id']);
            $unit = $p ? (float)($service['period'] === 'yearly' ? $p['price_yearly'] : $p['price_monthly']) : null;
        }
        if ($unit === null || $unit <= 0) {
            return null;
        }
        $rate = Cart::vatRate($user);
        $vat = round($unit * $rate / 100, 2);
        $orderId = DB::insert('orders', [
            'user_id' => $user['id'], 'kind' => 'renewal', 'status' => 'pending',
            'subtotal' => $unit, 'vat_rate' => $rate, 'vat_amount' => $vat, 'total' => round($unit + $vat, 2),
            'currency' => Config::get('app.currency', 'EUR'), 'payment_method' => 'invoice',
            'billing' => json_encode(array_intersect_key($user, array_flip(['name', 'company', 'street', 'zip', 'city', 'country', 'vat_id', 'email'])), JSON_UNESCAPED_UNICODE),
        ]);
        self::setNumber($orderId);
        DB::insert('order_items', [
            'order_id' => $orderId, 'type' => $service['type'], 'product_id' => $service['product_id'], 'service_id' => $service['id'],
            'title' => $service['label'], 'period' => $service['period'], 'years' => $service['years'],
            'unit_net' => $unit, 'setup_net' => 0,
        ]);
        return $orderId;
    }

    private static function setNumber(int $id): void
    {
        DB::update('orders', ['number' => date('Y') . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT)], 'id = ?', [$id]);
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT * FROM orders WHERE id = ?', [$id]);
    }

    public static function items(int $orderId): array
    {
        return DB::all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
    }

    /** Idempotent: marks paid and provisions exactly once, even if webhook and browser return race. */
    public static function markPaid(int $orderId, string $ref = ''): bool
    {
        $changed = DB::run(
            "UPDATE orders SET status = 'paid', paid_at = ?, payment_ref = COALESCE(NULLIF(?, ''), payment_ref) WHERE id = ? AND status = 'pending'",
            [gmdate('Y-m-d H:i:s'), $ref, $orderId]
        )->rowCount();
        if ($changed === 0) {
            return false;
        }
        $order = self::find($orderId);
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$order['user_id']]);
        foreach (self::items($orderId) as $it) {
            if (!$it['service_id']) {
                continue;
            }
            if ($order['kind'] === 'renewal') {
                Provisioning::renew((int)$it['service_id']);
            } else {
                Provisioning::activate((int)$it['service_id']);
            }
        }
        Notify::user($user, 'payment_received', ['number' => $order['number']]);
        return true;
    }

    public static function cancel(int $orderId): void
    {
        DB::run("UPDATE orders SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$orderId]);
        DB::run("UPDATE services SET status = 'terminated' WHERE order_id = ? AND status = 'pending'", [$orderId]);
    }

    public static function fmt(float $v): string
    {
        return number_format($v, 2, '.', '') . ' ' . Config::get('app.currency', 'EUR');
    }
}
