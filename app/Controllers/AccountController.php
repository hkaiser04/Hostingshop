<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, Countries, DB};
use App\Services\{Orders};
use App\Services\Payment\Gateways;
use App\Services\Provisioning\Provisioning;

final class AccountController extends Controller
{
    public function dashboard(): void
    {
        $u = $this->requireLogin();
        $this->view('account/dashboard', [
            'services' => DB::all("SELECT * FROM services WHERE user_id = ? AND status != 'terminated' ORDER BY id DESC", [$u['id']]),
            'open' => DB::all("SELECT * FROM orders WHERE user_id = ? AND status = 'pending' ORDER BY id DESC", [$u['id']]),
        ], t('account.title'));
    }

    public function orders(): void
    {
        $u = $this->requireLogin();
        $this->view('account/orders', ['orders' => DB::all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 200', [$u['id']])], t('account.orders'));
    }

    private function myOrder(int $id, array $u): array
    {
        $o = DB::one('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$id, $u['id']]);
        if (!$o) {
            $this->notFound();
        }
        return $o;
    }

    public function order(array $p): void
    {
        $u = $this->requireLogin();
        $o = $this->myOrder((int)$p['id'], $u);
        $this->view('account/order', ['order' => $o, 'items' => Orders::items((int)$o['id']), 'methods' => Gateways::enabled()], $o['number']);
    }

    public function pay(array $p): void
    {
        $u = $this->requireLogin();
        $o = $this->myOrder((int)$p['id'], $u);
        $method = $this->input('method');
        if ($o['status'] !== 'pending' || !in_array($method, Gateways::enabled(), true)) {
            redirect(url('account/orders/' . $o['id']));
        }
        DB::update('orders', ['payment_method' => $method], 'id = ?', [$o['id']]);
        $o['payment_method'] = $method;
        try {
            $to = CheckoutController::startPayment($o, $u);
        } catch (\Throwable $e) {
            error_log('pay: ' . $e->getMessage());
            flash('error', t('checkout.err_payment'));
            redirect(url('account/orders/' . $o['id']));
        }
        redirect($to ?? url('account/orders/' . $o['id']));
    }

    /** Printable invoice (browser "Save as PDF"). */
    public function invoice(array $p): void
    {
        $u = $this->requireLogin();
        $o = \App\Core\Auth::isAdmin() ? Orders::find((int)$p['id']) : $this->myOrder((int)$p['id'], $u);
        if (!$o) {
            $this->notFound();
        }
        $items = Orders::items((int)$o['id']);
        $b = json_decode((string)$o['billing'], true) ?: [];
        require ROOT . '/views/account/invoice.php';
    }

    public function service(array $p): void
    {
        $u = $this->requireLogin();
        $s = Provisioning::load((int)$p['id']);
        if (!$s || (int)$s['user_id'] !== (int)$u['id']) {
            $this->notFound();
        }
        $this->view('account/service', ['s' => $s], $s['label']);
    }

    /** POST: new auth code after a rejected domain transfer. */
    public function transferCode(array $p): void
    {
        $u = $this->requireLogin();
        $s = Provisioning::load((int)$p['id']);
        if (!$s || (int)$s['user_id'] !== (int)$u['id']) {
            $this->notFound();
        }
        $code = \App\Services\Cart::cleanAuthCode($this->input('auth_code'));
        if ($code === null) {
            flash('error', t('transfer.code_required'));
        } elseif (!Provisioning::resubmitTransfer((int)$s['id'], $code)) {
            flash('error', t('transfer.cannot_resubmit'));
        } else {
            flash('ok', t('transfer.resubmitted'));
        }
        redirect(url('account/service/' . (int)$s['id']));
    }

    /** POST, returns the stored credentials as JSON for the "show" buttons. */
    public function reveal(array $p): void
    {
        $u = $this->requireLogin();
        $s = Provisioning::load((int)$p['id']);
        if (!$s || (int)$s['user_id'] !== (int)$u['id'] || $s['status'] === 'pending') {
            $this->json(['error' => 'not found'], 404);
        }
        Provisioning::log((int)$s['id'], 'reveal', true, 'by customer #' . $u['id']);
        $this->json(Provisioning::secrets($s));
    }

    public function profileForm(): void
    {
        $this->requireLogin();
        $this->view('account/profile', [], t('account.profile'));
    }

    public function profile(): void
    {
        $u = $this->requireLogin();
        $d = [
            'name' => $this->input('name'), 'company' => $this->input('company'), 'street' => $this->input('street'),
            'zip' => $this->input('zip'), 'city' => $this->input('city'), 'country' => strtoupper($this->input('country')),
            'vat_id' => strtoupper(preg_replace('/\s+/', '', $this->input('vat_id'))), 'phone' => $this->input('phone'),
        ];
        if ($d['name'] === '' || $d['street'] === '' || $d['zip'] === '' || $d['city'] === '' || !Countries::valid($d['country'])) {
            flash('error', t('auth.err_required'));
            redirect(url('account/profile'));
        }
        $pw = (string)($_POST['password'] ?? '');
        if ($pw !== '') {
            if (strlen($pw) < 10) {
                flash('error', t('auth.err_password'));
                redirect(url('account/profile'));
            }
        }
        DB::update('users', $d, 'id = ?', [$u['id']]);
        if ($pw !== '') {
            \App\Core\Auth::setPassword((int)$u['id'], $pw, true); // ends other sessions, keeps this one
        }
        flash('ok', t('account.saved'));
        redirect(url('account/profile'));
    }
}
