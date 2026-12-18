<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Config, Controller, Crypto, DB, Totp};
use App\Services\Notify;

/** Password reset by email, second factor at login, and the account security page. */
final class SecurityController extends Controller
{
    // ------------------------------------------------------------------ password reset

    public function forgotForm(): void
    {
        $this->view('auth/forgot', [], t('auth.forgot_title'));
    }

    public function forgot(): void
    {
        $key = 'r:' . ($_SERVER['REMOTE_ADDR'] ?? '0');
        $recent = (int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > ?', [$key, gmdate('Y-m-d H:i:s', time() - 3600)]);
        DB::insert('login_attempts', ['ip' => $key]);

        $u = DB::one('SELECT * FROM users WHERE email = ?', [strtolower($this->input('email'))]);
        if ($u && $recent < 5) {
            $token = bin2hex(random_bytes(32));
            DB::run('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [gmdate('Y-m-d H:i:s'), $u['id']]);
            DB::insert('password_resets', [
                'user_id' => $u['id'], 'token_hash' => hash('sha256', $token), 'expires_at' => gmdate('Y-m-d H:i:s', time() + 3600),
            ]);
            Notify::user($u, 'password_reset', ['url' => rtrim((string)Config::get('app.url'), '/') . '/' . lang() . '/reset/' . $token]);
        }
        // Same answer whether the address exists or not, so the form cannot be used to find out who has an account.
        flash('info', t('auth.reset_sent'));
        redirect(url('login'));
    }

    private function resetRow(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return DB::one(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), gmdate('Y-m-d H:i:s')]
        );
    }

    public function resetForm(array $p): void
    {
        $this->view('auth/reset', ['valid' => (bool)$this->resetRow($p['token']), 'token' => $p['token']], t('auth.reset_title'));
    }

    public function reset(array $p): void
    {
        $row = $this->resetRow($p['token']);
        if (!$row) {
            $this->view('auth/reset', ['valid' => false, 'token' => $p['token']], t('auth.reset_title'));
            return;
        }
        $pw = (string)($_POST['password'] ?? '');
        if (strlen($pw) < 10) {
            flash('error', t('auth.err_password'));
            redirect(url('reset/' . $p['token']));
        }
        if (!hash_equals($pw, (string)($_POST['password2'] ?? ''))) {
            flash('error', t('auth.err_match'));
            redirect(url('reset/' . $p['token']));
        }
        Auth::setPassword((int)$row['user_id'], $pw);
        DB::run('UPDATE password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [gmdate('Y-m-d H:i:s'), $row['user_id']]);
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$row['user_id']]);
        Notify::user($u, 'password_changed');
        flash('ok', t('auth.reset_done'));
        redirect(url('login'));
    }

    // ------------------------------------------------------------------ second factor at login

    private function pending(): ?array
    {
        $p = $_SESSION['2fa_pending'] ?? null;
        if (!$p || time() - (int)$p['ts'] > 600) {
            unset($_SESSION['2fa_pending']);
            return null;
        }
        return $p;
    }

    public function twofaForm(): void
    {
        if (!$this->pending()) {
            redirect(url('login'));
        }
        $this->view('auth/twofactor', [], t('auth.2fa_title'));
    }

    public function twofa(): void
    {
        $p = $this->pending();
        if (!$p) {
            flash('error', t('auth.2fa_expired'));
            redirect(url('login'));
        }
        if (Auth::tooManyAttempts()) {
            flash('error', t('auth.too_many'));
            redirect(url('login/2fa'));
        }
        $u = DB::one('SELECT * FROM users WHERE id = ?', [$p['uid']]);
        $code = preg_replace('/\s+/', '', $this->input('code'));
        if (!$u || !$this->checkSecondFactor($u, $code)) {
            Auth::recordFailure();
            flash('error', t('auth.2fa_invalid'));
            redirect(url('login/2fa'));
        }
        $cart = $_SESSION['cart'] ?? [];
        unset($_SESSION['2fa_pending']);
        Auth::login((int)$u['id']);
        $_SESSION['cart'] = $cart;
        (new AuthController())->goAfterLogin($p['after'] ?? null, $u);
    }

    /** Accepts a current authenticator code or an unused recovery code. Burns whichever was used. */
    private function checkSecondFactor(array $u, string $code): bool
    {
        if (preg_match('/^\d{6}$/', $code)) {
            $secret = Crypto::decrypt($u['totp_secret']);
            $step = $secret ? Totp::verify($secret, $code, (int)$u['totp_last_step']) : null;
            if ($step === null) {
                return false;
            }
            DB::update('users', ['totp_last_step' => $step], 'id = ?', [$u['id']]);
            return true;
        }
        $hashes = json_decode((string)$u['recovery_codes'], true) ?: [];
        $h = Totp::hashRecovery($code);
        foreach ($hashes as $i => $stored) {
            if (hash_equals($stored, $h)) {
                unset($hashes[$i]);
                DB::update('users', ['recovery_codes' => json_encode(array_values($hashes))], 'id = ?', [$u['id']]);
                return true;
            }
        }
        return false;
    }

    // ------------------------------------------------------------------ account security page

    public function security(): void
    {
        $u = $this->requireLogin();
        $data = ['enabled' => (bool)$u['totp_enabled'], 'remaining' => count(json_decode((string)$u['recovery_codes'], true) ?: [])];
        $data['newCodes'] = $_SESSION['new_recovery'] ?? null;
        unset($_SESSION['new_recovery']);
        if (!$data['enabled']) {
            $_SESSION['totp_setup'] ??= Totp::generateSecret();
            $secret = $_SESSION['totp_setup'];
            $data['secret'] = $secret;
            $data['secretGrouped'] = trim(chunk_split($secret, 4, ' '));
            $data['uri'] = Totp::uri($secret, $u['email'], (string)Config::get('app.name'));
        }
        $this->view('account/security', $data, t('account.security'));
    }

    public function enable(): void
    {
        $u = $this->requireLogin();
        $secret = $_SESSION['totp_setup'] ?? null;
        if ($u['totp_enabled'] || !$secret) {
            redirect(url('account/security'));
        }
        if (Auth::tooManyAttempts()) {
            flash('error', t('auth.too_many'));
            redirect(url('account/security'));
        }
        $step = Totp::verify($secret, preg_replace('/\s+/', '', $this->input('code')));
        if ($step === null) {
            Auth::recordFailure();
            flash('error', t('security.bad_code'));
            redirect(url('account/security'));
        }
        $codes = Totp::newRecoveryCodes();
        DB::update('users', [
            'totp_secret' => Crypto::encrypt($secret), 'totp_enabled' => 1, 'totp_last_step' => $step,
            'recovery_codes' => json_encode(array_map([Totp::class, 'hashRecovery'], $codes)),
        ], 'id = ?', [$u['id']]);
        unset($_SESSION['totp_setup']);
        $_SESSION['new_recovery'] = $codes;
        flash('ok', t('security.enabled_ok'));
        redirect(url('account/security'));
    }

    /** Both disabling 2FA and creating new recovery codes need the password again. */
    private function confirmPassword(array $u): void
    {
        if (Auth::tooManyAttempts()) {
            flash('error', t('auth.too_many'));
            redirect(url('account/security'));
        }
        if (!password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            Auth::recordFailure();
            flash('error', t('security.bad_password'));
            redirect(url('account/security'));
        }
    }

    public function disable(): void
    {
        $u = $this->requireLogin();
        if (!$u['totp_enabled']) {
            redirect(url('account/security'));
        }
        $this->confirmPassword($u);
        if (!$this->checkSecondFactor($u, preg_replace('/\s+/', '', $this->input('code')))) {
            Auth::recordFailure();
            flash('error', t('security.bad_code'));
            redirect(url('account/security'));
        }
        DB::update('users', ['totp_secret' => null, 'totp_enabled' => 0, 'totp_last_step' => 0, 'recovery_codes' => null], 'id = ?', [$u['id']]);
        flash('ok', t('security.disabled_ok'));
        redirect(url('account/security'));
    }

    public function recovery(): void
    {
        $u = $this->requireLogin();
        if (!$u['totp_enabled']) {
            redirect(url('account/security'));
        }
        $this->confirmPassword($u);
        $codes = Totp::newRecoveryCodes();
        DB::update('users', ['recovery_codes' => json_encode(array_map([Totp::class, 'hashRecovery'], $codes))], 'id = ?', [$u['id']]);
        $_SESSION['new_recovery'] = $codes;
        redirect(url('account/security'));
    }
}
