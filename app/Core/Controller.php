<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function view(string $tpl, array $data = [], string $title = ''): void
    {
        $file = ROOT . '/views/' . $tpl . '.php';
        $user = Auth::user();
        $cartCount = count($_SESSION['cart'] ?? []);
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();
        $pageTitle = $title;
        require ROOT . '/views/layout.php';
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function requireLogin(): array
    {
        $u = Auth::user();
        if (!$u) {
            $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '/';
            redirect(url('login'));
        }
        return $u;
    }

    protected function requireAdmin(): array
    {
        $u = $this->requireLogin();
        if (!Auth::isAdmin()) {
            $this->notFound();
        }
        if (Config::get('security.require_2fa_admin', true) && empty($u['totp_enabled'])) {
            flash('error', t('security.admin_required'));
            redirect(url('account/security'));
        }
        return $u;
    }

    protected function notFound(): never
    {
        http_response_code(404);
        $this->view('errors/404', [], '404');
        exit;
    }

    protected function input(string $key, string $default = ''): string
    {
        return trim((string)($_POST[$key] ?? $_GET[$key] ?? $default));
    }
}
