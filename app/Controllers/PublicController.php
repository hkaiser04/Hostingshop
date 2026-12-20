<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Controller, DB};
use App\Services\{Catalog};
use App\Services\Registrar\RegistrarFactory;

final class PublicController extends Controller
{
    public function home(): void
    {
        $from = [];
        foreach (Catalog::TYPES as $t) {
            $from[$t] = DB::val('SELECT MIN(price_monthly) FROM products WHERE type = ? AND active = 1', [$t]);
        }
        $this->view('pages/home', [
            'from' => $from,
            'tlds' => array_slice(Catalog::tlds(), 0, 6),
            'allTlds' => Catalog::tlds(),
            'products' => ['hosting' => Catalog::products('hosting'), 'vm' => Catalog::products('vm'), 'voip' => Catalog::products('voip')],
            'os' => array_keys((array)\App\Core\Config::get('proxmox.templates', [])),
        ], t('home.title'));
    }

    public function shop(array $p): void
    {
        if (!in_array($p['type'], Catalog::TYPES, true)) {
            $this->notFound();
        }
        $this->view('shop/list', ['type' => $p['type'], 'products' => Catalog::products($p['type'])], t('nav.' . $p['type']));
    }

    public function product(array $p): void
    {
        $prod = in_array($p['type'], Catalog::TYPES, true) ? Catalog::bySlug($p['type'], $p['slug']) : null;
        if (!$prod) {
            $this->notFound();
        }
        $this->view('shop/product', [
            'type' => $p['type'],
            'p' => $prod,
            'specs' => Catalog::specs($prod),
            'os' => array_keys((array)\App\Core\Config::get('proxmox.templates', [])),
        ], tr($prod['name']));
    }

    public function domains(): void
    {
        $this->view('shop/domains', ['tlds' => Catalog::tlds(), 'q' => $this->input('q')], t('nav.domains'));
    }

    /** GET /whois?q=example.at  – server rendered, works without JavaScript */
    public function whois(): void
    {
        $q = $this->input('q');
        $domain = $result = $error = null;
        if ($q !== '') {
            $domain = RegistrarFactory::normalize($q);
            if (!$domain) {
                $error = t('whois.invalid');
            } elseif (!$this->whoisAllowed()) {
                $error = t('whois.rate_limit');
            } else {
                $result = \App\Services\Whois::lookup($domain);
            }
        }
        $split = $domain ? Catalog::splitDomain($domain) : null;
        $tld = $split ? Catalog::tld($split[1]) : null;
        $this->view('shop/whois', [
            'q' => $q, 'domain' => $domain, 'result' => $result, 'error' => $error,
            'tldPrice' => $tld,
            'endingSold' => $tld !== null,
            'hosting' => $domain ? Catalog::products('hosting') : [],
            'vms' => $domain ? Catalog::products('vm') : [],
            'host' => $domain ? (string)preg_replace('/[^a-z0-9-]/', '', strtolower(explode('.', $domain)[0])) : '',
        ], t('whois.title'));
    }

    /** GET /api/catalog – read-only product and TLD list for the WordPress theme (no customer data, no secrets) */
    public function catalog(): void
    {
        $out = ['version' => 1, 'products' => [], 'tlds' => []];
        foreach (Catalog::TYPES as $type) {
            foreach (Catalog::products($type) as $p) {
                $out['products'][] = [
                    'type' => $type, 'slug' => $p['slug'],
                    'name' => json_decode((string)$p['name'], true) ?: [],
                    'description' => json_decode((string)$p['description'], true) ?: [],
                    'features' => json_decode((string)$p['features'], true) ?: [],
                    'specs' => Catalog::specs($p),
                    'price_monthly' => (float)$p['price_monthly'], 'price_yearly' => (float)$p['price_yearly'],
                    'setup_fee' => (float)$p['setup_fee'], 'featured' => (int)$p['featured'] === 1,
                ];
            }
        }
        foreach (Catalog::tlds() as $t) {
            $out['tlds'][] = ['tld' => $t['tld'], 'register' => (float)$t['price_register'], 'renew' => (float)$t['price_renew'], 'transfer' => (float)$t['price_transfer']];
        }
        header('Access-Control-Allow-Origin: *');
        $this->json($out);
    }

    /** GET /transfer?domain=example.at  – transfer form, with a quick check of the domain when it is given */
    public function transfer(): void
    {
        $q = $this->input('domain');
        $domain = $result = $error = null;
        if ($q !== '') {
            $domain = RegistrarFactory::normalize($q);
            $split = $domain ? Catalog::splitDomain($domain) : null;
            if (!$domain) {
                $error = t('whois.invalid');
            } elseif (!$split) {
                $error = t('transfer.tld_not_sold', ['tld' => substr($domain, (int)strrpos($domain, '.') + 1)]);
                $domain = null;
            } elseif ($this->whoisAllowed()) {
                $result = \App\Services\Whois::lookup($domain);
            }
        }
        $split = $domain ? Catalog::splitDomain($domain) : null;
        $this->view('shop/transfer', [
            'q' => $q, 'domain' => $domain, 'result' => $result, 'error' => $error,
            'tldPrice' => $split ? Catalog::tld($split[1]) : null,
            'tlds' => Catalog::tlds(),
        ], t('transfer.title'));
    }

    /** 30 lookups per hour and IP. Lookups hit external servers, so they must not be free to spam. */
    private function whoisAllowed(): bool
    {
        $key = 'w:' . ($_SERVER['REMOTE_ADDR'] ?? '0');
        $since = gmdate('Y-m-d H:i:s', time() - 3600);
        DB::run('DELETE FROM login_attempts WHERE ip = ? AND created_at < ?', [$key, $since]);
        if ((int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ?', [$key]) >= 30) {
            return false;
        }
        DB::insert('login_attempts', ['ip' => $key]);
        return true;
    }

    public function page(array $p): void
    {
        if (!in_array($p['slug'], ['imprint', 'privacy', 'terms'], true)) {
            $this->notFound();
        }
        $this->view('pages/legal', ['slug' => $p['slug']], t('legal.' . $p['slug']));
    }

    /** GET /api/domain-check?domain=example.com  (one domain per call so the UI can fire them in parallel) */
    public function domainCheck(): void
    {
        $n = $_SESSION['dc_n'] ?? 0;
        $win = $_SESSION['dc_t'] ?? 0;
        if (time() - $win > 600) {
            $n = 0;
            $win = time();
        }
        if (++$n > 80) {
            $this->json(['error' => t('domain.rate_limit')], 429);
        }
        $_SESSION['dc_n'] = $n;
        $_SESSION['dc_t'] = $win;
        session_write_close(); // do not block parallel checks on the session lock

        $domain = RegistrarFactory::normalize((string)($_GET['domain'] ?? ''));
        $split = $domain ? Catalog::splitDomain($domain) : null;
        if (!$domain || !$split) {
            $this->json(['error' => t('domain.invalid')], 422);
        }
        $tld = Catalog::tld($split[1]);
        try {
            $available = RegistrarFactory::get()->isAvailable($domain);
        } catch (\Throwable $e) {
            error_log('domain-check: ' . $e->getMessage());
            $available = null;
        }
        $this->json([
            'domain' => $domain,
            'available' => $available,
            'price' => money($tld['price_register']),
            'renew' => money($tld['price_renew']),
        ]);
    }
}
