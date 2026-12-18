<?php
declare(strict_types=1);

namespace App\Core;

final class Countries
{
    private const EN = [
        'AT' => 'Austria', 'DE' => 'Germany', 'CH' => 'Switzerland', 'LI' => 'Liechtenstein', 'BE' => 'Belgium', 'BG' => 'Bulgaria',
        'HR' => 'Croatia', 'CY' => 'Cyprus', 'CZ' => 'Czechia', 'DK' => 'Denmark', 'EE' => 'Estonia', 'FI' => 'Finland', 'FR' => 'France',
        'GR' => 'Greece', 'HU' => 'Hungary', 'IE' => 'Ireland', 'IT' => 'Italy', 'LV' => 'Latvia', 'LT' => 'Lithuania', 'LU' => 'Luxembourg',
        'MT' => 'Malta', 'NL' => 'Netherlands', 'PL' => 'Poland', 'PT' => 'Portugal', 'RO' => 'Romania', 'SK' => 'Slovakia', 'SI' => 'Slovenia',
        'ES' => 'Spain', 'SE' => 'Sweden', 'GB' => 'United Kingdom', 'NO' => 'Norway', 'US' => 'United States',
    ];
    private const DE = [
        'AT' => 'Österreich', 'DE' => 'Deutschland', 'CH' => 'Schweiz', 'LI' => 'Liechtenstein', 'BE' => 'Belgien', 'BG' => 'Bulgarien',
        'HR' => 'Kroatien', 'CY' => 'Zypern', 'CZ' => 'Tschechien', 'DK' => 'Dänemark', 'EE' => 'Estland', 'FI' => 'Finnland', 'FR' => 'Frankreich',
        'GR' => 'Griechenland', 'HU' => 'Ungarn', 'IE' => 'Irland', 'IT' => 'Italien', 'LV' => 'Lettland', 'LT' => 'Litauen', 'LU' => 'Luxemburg',
        'MT' => 'Malta', 'NL' => 'Niederlande', 'PL' => 'Polen', 'PT' => 'Portugal', 'RO' => 'Rumänien', 'SK' => 'Slowakei', 'SI' => 'Slowenien',
        'ES' => 'Spanien', 'SE' => 'Schweden', 'GB' => 'Vereinigtes Königreich', 'NO' => 'Norwegen', 'US' => 'Vereinigte Staaten',
    ];

    public static function list(): array
    {
        return I18n::lang() === 'de' ? self::DE : self::EN;
    }

    public static function valid(string $code): bool
    {
        return isset(self::EN[$code]);
    }
}
