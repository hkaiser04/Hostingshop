<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

final class Catalog
{
    public const TYPES = ['hosting', 'vm', 'voip'];

    public static function products(string $type, bool $onlyActive = true): array
    {
        return DB::all(
            'SELECT * FROM products WHERE type = ?' . ($onlyActive ? ' AND active = 1' : '') . ' ORDER BY sort, id',
            [$type]
        );
    }

    public static function product(int $id): ?array
    {
        return DB::one('SELECT * FROM products WHERE id = ?', [$id]);
    }

    public static function bySlug(string $type, string $slug): ?array
    {
        return DB::one('SELECT * FROM products WHERE type = ? AND slug = ? AND active = 1', [$type, $slug]);
    }

    public static function specs(?array $product): array
    {
        return $product ? (json_decode((string)$product['specs'], true) ?: []) : [];
    }

    public static function tlds(bool $onlyActive = true): array
    {
        return DB::all('SELECT * FROM tld_prices' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY sort, tld');
    }

    public static function tld(string $tld): ?array
    {
        return DB::one('SELECT * FROM tld_prices WHERE tld = ? AND active = 1', [ltrim(strtolower($tld), '.')]);
    }

    /** Split "example.co.at" into [name, tld] using the configured TLD list (longest match wins). */
    public static function splitDomain(string $domain): ?array
    {
        $best = null;
        foreach (DB::all('SELECT tld FROM tld_prices WHERE active = 1') as $r) {
            $t = $r['tld'];
            if (str_ends_with($domain, '.' . $t) && ($best === null || strlen($t) > strlen($best))) {
                $best = $t;
            }
        }
        if ($best === null) {
            return null;
        }
        $name = substr($domain, 0, -(strlen($best) + 1));
        return $name !== '' && !str_contains($name, '.') ? [$name, $best] : null;
    }
}
