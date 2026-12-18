<?php
declare(strict_types=1);

namespace App\Services\Payment;

use App\Core\{Config, Http};

final class Gateways
{
    public static function enabled(): array
    {
        return array_values(array_intersect(['invoice', 'stripe', 'paypal'], (array)Config::get('payment.methods', ['invoice'])));
    }

    public static function absolute(string $path): string
    {
        return rtrim((string)Config::get('app.url'), '/') . $path;
    }

    // ---------------------------------------------------------------- Stripe (Checkout, hosted page)

    public static function stripeCheckout(array $order, array $user): string
    {
        $key = (string)Config::get('payment.stripe.secret');
        if ($key === '') {
            throw new \RuntimeException('Stripe is not configured');
        }
        $lang = $user['lang'] ?? 'de';
        $r = (new Http())->request('POST', 'https://api.stripe.com/v1/checkout/sessions', [
            'mode' => 'payment',
            'success_url' => self::absolute("/$lang/checkout/stripe-return?order={$order['id']}&session_id={CHECKOUT_SESSION_ID}"),
            'cancel_url' => self::absolute("/$lang/account/orders/{$order['id']}"),
            'client_reference_id' => (string)$order['id'],
            'customer_email' => $user['email'],
            'locale' => in_array($lang, ['de', 'en', 'fr', 'es', 'it'], true) ? $lang : 'auto',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower((string)$order['currency']),
                    'unit_amount' => (int)round((float)$order['total'] * 100),
                    'product_data' => ['name' => Config::get('app.name') . ' – ' . $order['number']],
                ],
            ]],
            'metadata' => ['order_id' => (string)$order['id']],
        ], ['Authorization: Bearer ' . $key]);
        if (empty($r['json']['url'])) {
            throw new \RuntimeException('Stripe: ' . ($r['json']['error']['message'] ?? 'HTTP ' . $r['status']));
        }
        return (string)$r['json']['url'];
    }

    /** Returns the session when it exists and is paid, otherwise null. */
    public static function stripeSession(string $sessionId): ?array
    {
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sessionId)) {
            return null;
        }
        $r = (new Http())->request('GET', 'https://api.stripe.com/v1/checkout/sessions/' . $sessionId, null, [
            'Authorization: Bearer ' . Config::get('payment.stripe.secret'),
        ]);
        return $r['status'] === 200 && is_array($r['json']) ? $r['json'] : null;
    }

    /** Verify a Stripe-Signature header (HMAC-SHA256, 5 minute tolerance). */
    public static function stripeVerify(string $payload, string $header): bool
    {
        $secret = (string)Config::get('payment.stripe.webhook_secret');
        if ($secret === '' || $header === '') {
            return false;
        }
        $t = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $t = (int)$v;
            } elseif ($k === 'v1') {
                $sigs[] = $v;
            }
        }
        if (!$t || abs(time() - $t) > 300) {
            return false;
        }
        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
        foreach ($sigs as $s) {
            if (hash_equals($expected, $s)) {
                return true;
            }
        }
        return false;
    }

    // ---------------------------------------------------------------- PayPal (Orders v2)

    private static function paypalBase(): string
    {
        return Config::get('payment.paypal.sandbox', true) ? 'https://api-m.sandbox.paypal.com' : 'https://api-m.paypal.com';
    }

    private static function paypalToken(Http $http): string
    {
        $c = Config::get('payment.paypal');
        $r = $http->request('POST', self::paypalBase() . '/v1/oauth2/token', 'grant_type=client_credentials', [
            'Authorization: Basic ' . base64_encode($c['client_id'] . ':' . $c['secret']),
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        if (empty($r['json']['access_token'])) {
            throw new \RuntimeException('PayPal auth failed (HTTP ' . $r['status'] . ')');
        }
        return (string)$r['json']['access_token'];
    }

    /** @return array{id:string,url:string} */
    public static function paypalCreate(array $order, array $user): array
    {
        $http = new Http();
        $token = self::paypalToken($http);
        $lang = $user['lang'] ?? 'de';
        $r = $http->request('POST', self::paypalBase() . '/v2/checkout/orders', json_encode([
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $order['number'],
                'custom_id' => (string)$order['id'],
                'description' => Config::get('app.name') . ' ' . $order['number'],
                'amount' => ['currency_code' => $order['currency'], 'value' => number_format((float)$order['total'], 2, '.', '')],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'user_action' => 'PAY_NOW',
                'return_url' => self::absolute("/$lang/checkout/paypal-return"),
                'cancel_url' => self::absolute("/$lang/account/orders/{$order['id']}"),
            ]]],
        ]), ['Authorization: Bearer ' . $token, 'Content-Type: application/json', 'PayPal-Request-Id: ord-' . $order['id'] . '-' . bin2hex(random_bytes(4))]);

        $url = '';
        foreach ($r['json']['links'] ?? [] as $l) {
            if (in_array($l['rel'], ['payer-action', 'approve'], true)) {
                $url = $l['href'];
            }
        }
        if (empty($r['json']['id']) || $url === '') {
            throw new \RuntimeException('PayPal: ' . ($r['json']['message'] ?? 'HTTP ' . $r['status']));
        }
        return ['id' => (string)$r['json']['id'], 'url' => $url];
    }

    /** Capture an approved PayPal order. Returns the captured payload only when COMPLETED. */
    public static function paypalCapture(string $paypalOrderId): ?array
    {
        if (!preg_match('/^[A-Za-z0-9-]+$/', $paypalOrderId)) {
            return null;
        }
        $http = new Http();
        $token = self::paypalToken($http);
        $r = $http->request('POST', self::paypalBase() . '/v2/checkout/orders/' . $paypalOrderId . '/capture', '{}', [
            'Authorization: Bearer ' . $token, 'Content-Type: application/json',
        ]);
        $status = $r['json']['status'] ?? '';
        if ($status === 'COMPLETED') {
            return $r['json'];
        }
        // Already captured (e.g. page reload)? Ask for the order state.
        $g = $http->request('GET', self::paypalBase() . '/v2/checkout/orders/' . $paypalOrderId, null, ['Authorization: Bearer ' . $token]);
        return ($g['json']['status'] ?? '') === 'COMPLETED' ? $g['json'] : null;
    }
}
