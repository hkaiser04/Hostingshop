<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Auth, DB};

/** Small key/value store for settings an admin changes in the browser. */
final class Settings
{
    public const DESIGNS = ['rack', 'konsole', 'farbflaechen'];
    public const DEFAULT_DESIGN = 'rack';

    private static ?array $cache = null;

    private static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (DB::all('SELECT k, v FROM settings') as $r) {
                    self::$cache[$r['k']] = $r['v'];
                }
            } catch (\PDOException) {
                // table not there yet (shop installed before settings existed): defaults apply until the first save
            }
        }
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        return self::all()[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        self::ensureTable();
        DB::run('DELETE FROM settings WHERE k = ?', [$key]);
        DB::insert('settings', ['k' => $key, 'v' => $value]);
        self::$cache = null;
    }

    public static function ensureTable(): void
    {
        $eng = DB::driver() === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        DB::pdo()->exec("CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT NULL)$eng");
    }

    /** The saved design, or the admin's preview (?preview=konsole) so a design can be looked at before saving. */
    public static function design(): string
    {
        $p = (string)($_GET['preview'] ?? '');
        if ($p !== '' && in_array($p, self::DESIGNS, true) && Auth::isAdmin()) {
            return $p;
        }
        $d = self::get('design', self::DEFAULT_DESIGN);
        return in_array($d, self::DESIGNS, true) ? $d : self::DEFAULT_DESIGN;
    }
}
