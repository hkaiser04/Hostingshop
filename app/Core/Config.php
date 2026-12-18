<?php
declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $c = [];

    public static function load(): void
    {
        $file = ROOT . '/config/config.php';
        if (!is_file($file)) {
            $file = ROOT . '/config/config.sample.php';
        }
        self::$c = require $file;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $v = self::$c;
        foreach (explode('.', $key) as $part) {
            if (!is_array($v) || !array_key_exists($part, $v)) {
                return $default;
            }
            $v = $v[$part];
        }
        return $v;
    }

    public static function set(string $key, mixed $value): void
    {
        $ref = &self::$c;
        foreach (explode('.', $key) as $part) {
            $ref = &$ref[$part];
        }
        $ref = $value;
    }
}
