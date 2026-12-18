<?php
declare(strict_types=1);

namespace App\Core;

final class I18n
{
    private static string $lang = 'de';
    private static array $cache = [];

    public static function langs(): array
    {
        return Config::get('app.langs', ['de', 'en']);
    }

    public static function set(string $lang): void
    {
        self::$lang = in_array($lang, self::langs(), true) ? $lang : (string)Config::get('app.default_lang', 'de');
    }

    public static function lang(): string
    {
        return self::$lang;
    }

    /** Pick best language from cookie, then Accept-Language header, then default. */
    public static function detect(): string
    {
        $langs = self::langs();
        $c = $_COOKIE['hs_lang'] ?? '';
        if (in_array($c, $langs, true)) {
            return $c;
        }
        foreach (explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') as $part) {
            $code = strtolower(substr(trim($part), 0, 2));
            if (in_array($code, $langs, true)) {
                return $code;
            }
        }
        return (string)Config::get('app.default_lang', 'de');
    }

    private static function load(string $lang): array
    {
        return self::$cache[$lang] ??= (is_file($f = ROOT . "/lang/$lang.php") ? require $f : []);
    }

    public static function t(string $key, array $repl = []): string
    {
        $s = self::load(self::$lang)[$key] ?? self::load('en')[$key] ?? $key;
        foreach ($repl as $k => $v) {
            $s = str_replace(':' . $k, (string)$v, $s);
        }
        return $s;
    }
}
