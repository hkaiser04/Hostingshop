<?php
declare(strict_types=1);

namespace App\Services\Registrar;

use App\Core\Config;

final class RegistrarFactory
{
    private static ?RegistrarInterface $inst = null;

    public static function get(): RegistrarInterface
    {
        return self::$inst ??= match (Config::get('registrar.driver', 'demo')) {
            'resellerclub' => new ResellerClubRegistrar(),
            'inwx' => new InwxRegistrar(),
            default => new DemoRegistrar(),
        };
    }

    /** Validate and normalise a domain name. Returns null when invalid (IDN is converted to punycode). */
    public static function normalize(string $d): ?string
    {
        $d = strtolower(trim($d));
        $d = preg_replace('#^https?://#', '', $d);
        $d = rtrim(explode('/', $d)[0], '.');
        if (function_exists('idn_to_ascii') && preg_match('/[^\x00-\x7F]/', $d)) {
            $d = (string)idn_to_ascii($d, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        }
        return preg_match('/^(?=.{4,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $d) ? $d : null;
    }
}
