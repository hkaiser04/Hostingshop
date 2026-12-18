<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Config, I18n, Mailer};

final class Notify
{
    /** Send a translated mail in the customer's own language. */
    public static function user(array $user, string $key, array $repl = []): void
    {
        $prev = I18n::lang();
        I18n::set((string)($user['lang'] ?? 'de'));
        $repl += ['name' => $user['name'], 'shop' => Config::get('app.name')];
        $body = t("mail.$key.body", $repl) . "\n\n" . t('mail.signature', $repl);
        Mailer::send($user['email'], t("mail.$key.subject", $repl), $body);
        I18n::set($prev);
    }

    public static function admin(string $subject, string $body): void
    {
        $to = (string)Config::get('mail.admin', '');
        if ($to !== '') {
            Mailer::send($to, '[' . Config::get('app.name') . '] ' . $subject, $body);
        }
    }
}
