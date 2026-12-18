<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Controller, Countries, DB};
use App\Services\Notify;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (Auth::user()) {
            redirect(url('account'));
        }
        $this->view('auth/login', [], t('auth.login'));
    }

    public function login(): void
    {
        if (Auth::tooManyAttempts()) {
            flash('error', t('auth.too_many'));
            redirect(url('login'));
        }
        $u = DB::one('SELECT * FROM users WHERE email = ?', [strtolower($this->input('email'))]);
        // Always run password_verify to keep timing similar for unknown users.
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsalt.abcdefghijklmnopqrstuvwxyzABCDE';
        if (!password_verify((string)($_POST['password'] ?? ''), $hash) || !$u) {
            Auth::recordFailure();
            flash('error', t('auth.invalid'));
            redirect(url('login'));
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            DB::update('users', ['password_hash' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT)], 'id = ?', [$u['id']]);
        }
        $cart = $_SESSION['cart'] ?? [];
        $after = $_SESSION['after_login'] ?? null;
        if (!empty($u['totp_enabled'])) {
            // Password is correct, but the session is not logged in until the second factor is verified.
            $_SESSION['2fa_pending'] = ['uid' => (int)$u['id'], 'after' => $after, 'ts' => time()];
            redirect(url('login/2fa'));
        }
        Auth::login((int)$u['id']);
        $_SESSION['cart'] = $cart;
        $this->goAfterLogin($after, $u);
    }

    public function goAfterLogin(?string $after, array $u): never
    {
        if ($after && preg_match('#^/(?!/)#', $after)) {
            redirect($after);
        }
        redirect(url($u['role'] === 'admin' ? 'admin' : 'account'));
    }

    public function registerForm(): void
    {
        if (Auth::user()) {
            redirect(url('account'));
        }
        $this->view('auth/register', [], t('auth.register'));
    }

    public function register(): void
    {
        $d = [
            'email' => strtolower($this->input('email')),
            'name' => $this->input('name'),
            'company' => $this->input('company'),
            'street' => $this->input('street'),
            'zip' => $this->input('zip'),
            'city' => $this->input('city'),
            'country' => strtoupper($this->input('country')),
            'vat_id' => strtoupper(preg_replace('/\s+/', '', $this->input('vat_id'))),
            'phone' => $this->input('phone'),
        ];
        $pw = (string)($_POST['password'] ?? '');
        $err = null;
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $err = t('auth.err_email');
        } elseif (strlen($pw) < 10) {
            $err = t('auth.err_password');
        } elseif ($d['name'] === '' || $d['street'] === '' || $d['zip'] === '' || $d['city'] === '' || !Countries::valid($d['country'])) {
            $err = t('auth.err_required');
        } elseif ($d['vat_id'] !== '' && !preg_match('/^[A-Z]{2}[A-Z0-9]{2,12}$/', $d['vat_id'])) {
            $err = t('auth.err_vat');
        } elseif (DB::val('SELECT 1 FROM users WHERE email = ?', [$d['email']])) {
            $err = t('auth.err_exists');
        }
        if ($err) {
            flash('error', $err);
            $this->view('auth/register', [], t('auth.register'));
            return;
        }
        $id = DB::insert('users', $d + ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'lang' => lang(), 'role' => 'customer']);
        $cart = $_SESSION['cart'] ?? [];
        $after = $_SESSION['after_login'] ?? null;
        Auth::login($id);
        $_SESSION['cart'] = $cart;
        Notify::user(DB::one('SELECT * FROM users WHERE id = ?', [$id]), 'welcome', ['url' => \App\Core\Config::get('app.url') . '/' . lang() . '/account']);
        $this->goAfterLogin($after, ['role' => 'customer']);
    }

    public function logout(): void
    {
        Auth::logout();
        redirect(url('/'));
    }
}
