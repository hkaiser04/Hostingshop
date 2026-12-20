<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers as C;

final class App
{
    public static function run(): void
    {
        Config::load();
        Session::start();

        if (Config::get('app.debug')) {
            ini_set('display_errors', '1');
            error_reporting(E_ALL);
        } else {
            ini_set('display_errors', '0');
        }
        date_default_timezone_set((string)Config::get('app.timezone', 'Europe/Vienna'));

        if (Config::get('app.secret') === 'CHANGE_ME_SECRET' && !Config::get('app.debug')) {
            http_response_code(500);
            exit('Not installed: run "php bin/install.php" first.');
        }

        self::securityHeaders();

        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
        $seg = $path === '/' ? [''] : explode('/', trim($path, '/'));
        $raw = str_starts_with($path, '/api/') || str_starts_with($path, '/webhook/');

        if (!$raw) {
            if (in_array($seg[0], I18n::langs(), true)) {
                I18n::set(array_shift($seg));
                $path = '/' . implode('/', $seg);
                if (($_COOKIE['hs_lang'] ?? '') !== I18n::lang()) {
                    setcookie('hs_lang', I18n::lang(), ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
                }
            } else {
                $q = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
                redirect('/' . I18n::detect() . ($path === '/' ? '/' : $path) . $q, 302);
            }
        } else {
            I18n::set(I18n::detect());
        }
        $GLOBALS['__path'] = $path;

        if ($method === 'POST' && !str_starts_with($path, '/webhook/') && !Session::checkCsrf()) {
            http_response_code(419);
            exit(t('error.csrf'));
        }

        $router = self::routes();
        try {
            if (!$router->dispatch($method, $path)) {
                http_response_code(404);
                (new class extends Controller {
                    public function show(): void
                    {
                        $this->view('errors/404', [], '404');
                    }
                })->show();
            }
        } catch (\Throwable $e) {
            error_log((string)$e);
            http_response_code(500);
            if (Config::get('app.debug')) {
                echo '<pre>' . e((string)$e) . '</pre>';
                return;
            }
            (new class extends Controller {
                public function show(): void
                {
                    $this->view('errors/500', [], '500');
                }
            })->show();
        }
    }

    private static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self' https://checkout.stripe.com https://www.paypal.com https://www.sandbox.paypal.com; frame-ancestors 'none'; base-uri 'self'");
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    private static function routes(): Router
    {
        $r = new Router();
        $r->get('/', [C\PublicController::class, 'home']);
        $r->get('/shop/{type}', [C\PublicController::class, 'shop']);
        $r->get('/shop/{type}/{slug}', [C\PublicController::class, 'product']);
        $r->get('/domains', [C\PublicController::class, 'domains']);
        $r->get('/whois', [C\PublicController::class, 'whois']);
        $r->get('/transfer', [C\PublicController::class, 'transfer']);
        $r->get('/page/{slug}', [C\PublicController::class, 'page']);
        $r->get('/api/catalog', [C\PublicController::class, 'catalog']);
        $r->get('/api/domain-check', [C\PublicController::class, 'domainCheck']);

        $r->get('/cart', [C\CartController::class, 'show']);
        $r->post('/cart/add', [C\CartController::class, 'add']);
        $r->post('/cart/remove', [C\CartController::class, 'remove']);

        $r->get('/checkout', [C\CheckoutController::class, 'form']);
        $r->post('/checkout', [C\CheckoutController::class, 'submit']);
        $r->get('/checkout/paypal-return', [C\CheckoutController::class, 'paypalReturn']);
        $r->get('/checkout/stripe-return', [C\CheckoutController::class, 'stripeReturn']);
        $r->get('/checkout/done/{id}', [C\CheckoutController::class, 'done']);
        $r->post('/webhook/stripe', [C\CheckoutController::class, 'stripeWebhook']);

        $r->get('/login', [C\AuthController::class, 'loginForm']);
        $r->post('/login', [C\AuthController::class, 'login']);
        $r->get('/register', [C\AuthController::class, 'registerForm']);
        $r->post('/register', [C\AuthController::class, 'register']);
        $r->post('/logout', [C\AuthController::class, 'logout']);
        $r->get('/forgot', [C\SecurityController::class, 'forgotForm']);
        $r->post('/forgot', [C\SecurityController::class, 'forgot']);
        $r->get('/reset/{token}', [C\SecurityController::class, 'resetForm']);
        $r->post('/reset/{token}', [C\SecurityController::class, 'reset']);
        $r->get('/login/2fa', [C\SecurityController::class, 'twofaForm']);
        $r->post('/login/2fa', [C\SecurityController::class, 'twofa']);
        $r->get('/account/security', [C\SecurityController::class, 'security']);
        $r->post('/account/security/enable', [C\SecurityController::class, 'enable']);
        $r->post('/account/security/disable', [C\SecurityController::class, 'disable']);
        $r->post('/account/security/recovery', [C\SecurityController::class, 'recovery']);

        $r->get('/account', [C\AccountController::class, 'dashboard']);
        $r->get('/account/orders', [C\AccountController::class, 'orders']);
        $r->get('/account/orders/{id}', [C\AccountController::class, 'order']);
        $r->post('/account/orders/{id}/pay', [C\AccountController::class, 'pay']);
        $r->get('/account/invoice/{id}', [C\AccountController::class, 'invoice']);
        $r->get('/account/service/{id}', [C\AccountController::class, 'service']);
        $r->post('/account/service/{id}/reveal', [C\AccountController::class, 'reveal']);
        $r->post('/account/service/{id}/transfer-code', [C\AccountController::class, 'transferCode']);
        $r->get('/account/profile', [C\AccountController::class, 'profileForm']);
        $r->post('/account/profile', [C\AccountController::class, 'profile']);

        $r->get('/admin', [C\AdminController::class, 'dashboard']);
        $r->get('/admin/orders', [C\AdminController::class, 'orders']);
        $r->get('/admin/orders/{id}', [C\AdminController::class, 'order']);
        $r->post('/admin/orders/{id}/paid', [C\AdminController::class, 'markPaid']);
        $r->post('/admin/orders/{id}/cancel', [C\AdminController::class, 'cancelOrder']);
        $r->get('/admin/services', [C\AdminController::class, 'services']);
        $r->post('/admin/services/{id}/{action}', [C\AdminController::class, 'serviceAction']);
        $r->get('/admin/products', [C\AdminController::class, 'products']);
        $r->get('/admin/products/{id}', [C\AdminController::class, 'productForm']);
        $r->post('/admin/products/{id}', [C\AdminController::class, 'productSave']);
        $r->get('/admin/tlds', [C\AdminController::class, 'tlds']);
        $r->post('/admin/tlds', [C\AdminController::class, 'tldSave']);
        $r->get('/admin/users', [C\AdminController::class, 'users']);
        $r->post('/admin/users/{id}/reset2fa', [C\AdminController::class, 'reset2fa']);
        $r->get('/admin/settings', [C\AdminController::class, 'settings']);
        $r->post('/admin/settings', [C\AdminController::class, 'settingsSave']);
        $r->get('/admin/log', [C\AdminController::class, 'log']);
        return $r;
    }
}
