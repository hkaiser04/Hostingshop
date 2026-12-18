<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Config, Controller};
use App\Services\{Cart, Catalog};
use App\Services\Registrar\RegistrarFactory;

final class CartController extends Controller
{
    public function show(): void
    {
        $lines = Cart::lines();
        $user = \App\Core\Auth::user();
        $rate = Cart::vatRate($user);
        $sub = Cart::subtotal($lines);
        $this->view('shop/cart', [
            'lines' => $lines, 'subtotal' => $sub, 'rate' => $rate,
            'vat' => round($sub * $rate / 100, 2),
        ], t('cart.title'));
    }

    public function add(): void
    {
        $type = $this->input('type');
        $back = $_SERVER['HTTP_REFERER'] ?? url('cart');
        $fail = function (string $msg) use ($back): never {
            flash('error', $msg);
            // only redirect back to our own pages
            $host = parse_url($back, PHP_URL_HOST);
            redirect($host === null || $host === ($_SERVER['HTTP_HOST'] ?? '') || str_starts_with($back, '/') ? $back : url('cart'));
        };

        if ($type === 'domain') {
            $domain = RegistrarFactory::normalize($this->input('domain'));
            if (!$domain || !Catalog::splitDomain($domain)) {
                $fail(t('domain.invalid'));
            }
            if (Cart::hasDomain($domain)) {
                redirect(url('cart'));
            }
            $mode = $this->input('mode') === 'transfer' ? 'transfer' : 'register';
            $this->addDomain($domain, $mode, $this->input('auth_code'), max(1, min(10, (int)$this->input('years', '1'))), $fail);
            redirect(url('cart'));
        }

        if (!in_array($type, Catalog::TYPES, true)) {
            $fail(t('error.generic'));
        }
        $product = Catalog::product((int)$this->input('product_id'));
        if (!$product || !$product['active'] || $product['type'] !== $type) {
            $fail(t('error.generic'));
        }
        $period = $this->input('period') === 'yearly' && (float)$product['price_yearly'] > 0 ? 'yearly' : 'monthly';
        $cfg = [];

        if ($type === 'hosting') {
            $domain = RegistrarFactory::normalize($this->input('domain'));
            if (!$domain) {
                $fail(t('product.domain_required'));
            }
            $cfg['domain'] = $domain;
            // Domain handling next to the hosting plan: own (default), register new, or transfer to us.
            $mode = $this->input('domain_mode');
            if ($mode === '' && $this->input('register_domain') === '1') {
                $mode = 'register'; // older links from the whois page
            }
            if (in_array($mode, ['register', 'transfer'], true) && !Cart::hasDomain($domain)) {
                $this->addDomain($domain, $mode, $this->input('auth_code'), 1, $fail);
            }
        } elseif ($type === 'vm') {
            $os = $this->input('os');
            if (!array_key_exists($os, (array)Config::get('proxmox.templates', []))) {
                $fail(t('product.os_required'));
            }
            $host = strtolower((string)preg_replace('/[^a-z0-9-]/i', '', $this->input('hostname')));
            $cfg = ['os' => $os, 'hostname' => substr($host, 0, 40)];
        }

        Cart::add(['type' => $type, 'product_id' => (int)$product['id'], 'period' => $period, 'cfg' => $cfg]);
        redirect(url('cart'));
    }

    public function remove(): void
    {
        Cart::remove($this->input('key'));
        redirect(url('cart'));
    }

    /**
     * Put a domain registration or transfer into the cart. Calls $fail (which redirects) when it cannot be sold.
     * A registrar outage never blocks the sale, a wrong guess is caught when the order is provisioned.
     */
    private function addDomain(string $domain, string $mode, string $authCode, int $years, callable $fail): void
    {
        $split = Catalog::splitDomain($domain);
        if (!$split) {
            $fail(t('domain.invalid'));
        }
        $free = null;
        try {
            $free = RegistrarFactory::get()->isAvailable($domain);
        } catch (\Throwable $e) {
            error_log('cart domain check: ' . $e->getMessage());
        }
        if ($mode === 'transfer') {
            $code = Cart::cleanAuthCode($authCode);
            if ($code === null) {
                $fail(t('transfer.code_required'));
            }
            if ($free === true) {
                $fail(t('transfer.is_free', ['domain' => $domain]));
            }
            Cart::addTransfer($domain, $split[1], $code);
            return;
        }
        if ($free === false) {
            $fail(t('domain.taken', ['domain' => $domain]));
        }
        Cart::add(['type' => 'domain', 'domain' => $domain, 'tld' => $split[1], 'years' => $years]);
    }
}
