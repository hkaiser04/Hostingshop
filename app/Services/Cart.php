<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, Crypto};

/** Session cart. Prices are always re-read from the database, the session only stores choices. */
final class Cart
{
    public static function raw(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    public static function add(array $item): void
    {
        $_SESSION['cart'][bin2hex(random_bytes(4))] = $item;
    }

    /** Auth codes are never kept in plain text, not even in the session. */
    public static function addTransfer(string $domain, string $tld, string $authCode): void
    {
        self::add(['type' => 'domain', 'mode' => 'transfer', 'domain' => $domain, 'tld' => $tld, 'years' => 1, 'auth' => Crypto::encrypt($authCode)]);
    }

    /** Trim and check an auth/EPP code. Formats differ per registry, so only the basics are checked. */
    public static function cleanAuthCode(string $code): ?string
    {
        $code = trim($code);
        return preg_match('/^[\x21-\x7E]{4,128}$/', $code) ? $code : null;
    }

    public static function remove(string $key): void
    {
        unset($_SESSION['cart'][$key]);
    }

    public static function clear(): void
    {
        unset($_SESSION['cart']);
    }

    public static function hasDomain(string $domain): bool
    {
        foreach (self::raw() as $i) {
            if (($i['type'] ?? '') === 'domain' && ($i['domain'] ?? '') === $domain) {
                return true;
            }
        }
        return false;
    }

    /** @return array<int,array> resolved lines with prices */
    public static function lines(): array
    {
        $out = [];
        foreach (self::raw() as $key => $i) {
            $type = $i['type'] ?? '';
            if ($type === 'domain') {
                $t = Catalog::tld((string)($i['tld'] ?? ''));
                if (!$t) {
                    continue;
                }
                if (($i['mode'] ?? '') === 'transfer') {
                    // A transfer includes one renewal year. The auth code stays encrypted all the way into the database.
                    $out[] = [
                        'key' => $key, 'type' => 'domain', 'product_id' => null, 'tld' => $t['tld'],
                        'title' => $i['domain'], 'period' => 'yearly', 'years' => 1,
                        'unit_net' => round((float)$t['price_transfer'], 2), 'setup_net' => 0.0,
                        'cfg' => ['domain' => $i['domain'], 'years' => 1, 'mode' => 'transfer', 'auth' => (string)($i['auth'] ?? '')],
                    ];
                    continue;
                }
                $years = max(1, min(10, (int)($i['years'] ?? 1)));
                $unit = (float)$t['price_register'] + (float)$t['price_renew'] * ($years - 1);
                $out[] = [
                    'key' => $key, 'type' => 'domain', 'product_id' => null, 'tld' => $t['tld'],
                    'title' => $i['domain'], 'period' => 'yearly', 'years' => $years,
                    'unit_net' => round($unit, 2), 'setup_net' => 0.0,
                    'cfg' => ['domain' => $i['domain'], 'years' => $years],
                ];
                continue;
            }
            $p = Catalog::product((int)($i['product_id'] ?? 0));
            if (!$p || !$p['active'] || $p['type'] !== $type) {
                continue;
            }
            $period = ($i['period'] ?? '') === 'yearly' && (float)$p['price_yearly'] > 0 ? 'yearly' : 'monthly';
            $out[] = [
                'key' => $key, 'type' => $type, 'product_id' => (int)$p['id'], 'tld' => null,
                'title' => tr($p['name']), 'period' => $period, 'years' => 1,
                'unit_net' => (float)($period === 'yearly' ? $p['price_yearly'] : $p['price_monthly']),
                'setup_net' => (float)$p['setup_fee'],
                'cfg' => $i['cfg'] ?? [],
            ];
        }
        return $out;
    }

    public static function subtotal(array $lines): float
    {
        return round(array_sum(array_map(static fn($l) => $l['unit_net'] + $l['setup_net'], $lines)), 2);
    }

    /** VAT rate in percent for a customer (simplified EU rules, see README). */
    public static function vatRate(?array $user): float
    {
        $rate = (float)Config::get('app.vat_rate', 20);
        $home = (string)Config::get('app.home_country', 'AT');
        $country = $user['country'] ?? $home;
        if ($country === $home) {
            return $rate;
        }
        $eu = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE'];
        if (in_array($country, $eu, true)) {
            // B2B with a VAT id: reverse charge. B2C: charged at the home rate (set up OSS rates if you need them).
            return !empty($user['vat_id']) ? 0.0 : $rate;
        }
        return 0.0;
    }
}
