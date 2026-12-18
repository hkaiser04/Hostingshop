<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['uid'] ?? null;
            self::$user = $id ? DB::one('SELECT * FROM users WHERE id = ?', [(int)$id]) : null;
            // A password change or reset bumps auth_version and thereby ends every other session of that user.
            if (self::$user && (int)($_SESSION['av'] ?? 0) !== (int)self::$user['auth_version']) {
                self::$user = null;
                unset($_SESSION['uid'], $_SESSION['av']);
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $userId;
        $_SESSION['av'] = (int)DB::val('SELECT auth_version FROM users WHERE id = ?', [$userId]);
        self::$loaded = false;
    }

    /** Set a new password and sign out all other sessions. Pass $keepSession for a logged-in user changing their own password. */
    public static function setPassword(int $userId, string $password, bool $keepSession = false): void
    {
        DB::run('UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $userId]);
        if ($keepSession) {
            $_SESSION['av'] = (int)DB::val('SELECT auth_version FROM users WHERE id = ?', [$userId]);
        }
        self::$loaded = false;
    }

    public static function logout(): void
    {
        $lang = I18n::lang();
        $_SESSION = [];
        session_regenerate_id(true);
        self::$loaded = false;
        self::$user = null;
        setcookie('hs_lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    }

    /** Throttle: max 8 failed logins per IP in 15 minutes. */
    public static function tooManyAttempts(): bool
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
        DB::run("DELETE FROM login_attempts WHERE created_at < ?", [gmdate('Y-m-d H:i:s', time() - 3600)]);
        $n = (int)DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > ?', [$ip, gmdate('Y-m-d H:i:s', time() - 900)]);
        return $n >= 8;
    }

    public static function recordFailure(): void
    {
        DB::insert('login_attempts', ['ip' => $_SERVER['REMOTE_ADDR'] ?? '0']);
    }
}
