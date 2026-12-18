<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, DB};
use App\Services\{Cart, Orders};
use App\Services\Payment\Gateways;

final class CheckoutController extends Controller
{
    public function form(): void
    {
        $user = $this->requireLogin();
        $lines = Cart::lines();
        if (!$lines) {
            redirect(url('cart'));
        }
        $rate = Cart::vatRate($user);
        $sub = Cart::subtotal($lines);
        $this->view('shop/checkout', [
            'lines' => $lines, 'subtotal' => $sub, 'rate' => $rate, 'vat' => round($sub * $rate / 100, 2),
            'methods' => Gateways::enabled(),
        ], t('checkout.title'));
    }

    public function submit(): void
    {
        $user = $this->requireLogin();
        $lines = Cart::lines();
        $method = $this->input('method');
        if (!$lines) {
            redirect(url('cart'));
        }
        if (!in_array($method, Gateways::enabled(), true) || empty($_POST['terms'])) {
            flash('error', empty($_POST['terms']) ? t('checkout.err_terms') : t('error.generic'));
            redirect(url('checkout'));
        }
        $orderId = Orders::create($user, $lines, $method);
        Cart::clear();
        $this->startOrRedirect($orderId, $user);
    }

    /** Send the customer to the payment provider (or to the order page for invoice payment). */
    public static function startPayment(array $order, array $user): ?string
    {
        switch ($order['payment_method']) {
            case 'stripe':
                return Gateways::stripeCheckout($order, $user);
            case 'paypal':
                $pp = Gateways::paypalCreate($order, $user);
                DB::update('orders', ['payment_ref' => $pp['id']], 'id = ?', [$order['id']]);
                return $pp['url'];
        }
        return null;
    }

    private function startOrRedirect(int $orderId, array $user): never
    {
        $order = Orders::find($orderId);
        try {
            $to = self::startPayment($order, $user);
        } catch (\Throwable $e) {
            error_log('payment start: ' . $e->getMessage());
            flash('error', t('checkout.err_payment'));
            redirect(url('account/orders/' . $orderId));
        }
        redirect($to ?? url('checkout/done/' . $orderId));
    }

    public function done(array $p): void
    {
        $user = $this->requireLogin();
        $order = DB::one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [(int)$p['id'], $user['id']]);
        if (!$order) {
            $this->notFound();
        }
        $this->view('shop/done', ['order' => $order, 'items' => Orders::items((int)$order['id'])], t('done.title'));
    }

    public function paypalReturn(): void
    {
        $user = $this->requireLogin();
        $token = $this->input('token');
        $order = DB::one("SELECT * FROM orders WHERE payment_ref = ? AND user_id = ? AND payment_method = 'paypal'", [$token, $user['id']]);
        if (!$order) {
            $this->notFound();
        }
        try {
            $cap = $order['status'] === 'pending' ? Gateways::paypalCapture($token) : ['status' => 'COMPLETED', 'purchase_units' => [['custom_id' => (string)$order['id']]]];
            $unit = $cap['purchase_units'][0] ?? [];
            if ($cap && (string)($unit['custom_id'] ?? '') === (string)$order['id']) {
                Orders::markPaid((int)$order['id']);
            } else {
                flash('error', t('checkout.err_payment'));
                redirect(url('account/orders/' . $order['id']));
            }
        } catch (\Throwable $e) {
            error_log('paypal return: ' . $e->getMessage());
            flash('error', t('checkout.err_payment'));
            redirect(url('account/orders/' . $order['id']));
        }
        redirect(url('checkout/done/' . $order['id']));
    }

    public function stripeReturn(): void
    {
        $user = $this->requireLogin();
        $order = DB::one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [(int)$this->input('order'), $user['id']]);
        if (!$order) {
            $this->notFound();
        }
        if ($order['status'] === 'pending') {
            $s = Gateways::stripeSession($this->input('session_id'));
            $ok = $s
                && ($s['payment_status'] ?? '') === 'paid'
                && (string)($s['client_reference_id'] ?? '') === (string)$order['id']
                && (int)($s['amount_total'] ?? -1) === (int)round((float)$order['total'] * 100);
            if ($ok) {
                Orders::markPaid((int)$order['id'], (string)($s['payment_intent'] ?? ''));
            }
            // If not paid yet (async methods like SEPA) the webhook will complete it later.
        }
        redirect(url('checkout/done/' . $order['id']));
    }

    public function stripeWebhook(): void
    {
        $payload = (string)file_get_contents('php://input');
        if (!Gateways::stripeVerify($payload, (string)($_SERVER['HTTP_STRIPE_SIGNATURE'] ?? ''))) {
            $this->json(['error' => 'bad signature'], 400);
        }
        $event = json_decode($payload, true);
        $type = $event['type'] ?? '';
        $obj = $event['data']['object'] ?? [];
        if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true) && ($obj['payment_status'] ?? '') === 'paid') {
            $order = Orders::find((int)($obj['client_reference_id'] ?? 0));
            if ($order && (int)($obj['amount_total'] ?? -1) === (int)round((float)$order['total'] * 100)) {
                Orders::markPaid((int)$order['id'], (string)($obj['payment_intent'] ?? ''));
            }
        }
        $this->json(['received' => true]);
    }
}
