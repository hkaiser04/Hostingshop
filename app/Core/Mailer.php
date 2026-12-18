<?php
declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $to = str_replace(["\r", "\n"], '', $to);
        $subject = str_replace(["\r", "\n"], ' ', $subject);
        $cfg = Config::get('mail', []);
        $transport = $cfg['transport'] ?? 'log';
        $from = $cfg['from'] ?? 'noreply@localhost';
        $fromName = str_replace(["\r", "\n", '"'], '', (string)($cfg['from_name'] ?? Config::get('app.name')));

        try {
            if ($transport === 'log') {
                @file_put_contents(
                    ROOT . '/storage/mail.log',
                    '[' . date('c') . "] To: $to\nSubject: $subject\n$body\n\n",
                    FILE_APPEND | LOCK_EX
                );
                return true;
            }
            $headers = "From: \"$fromName\" <$from>\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
            $encSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            if ($transport === 'mail') {
                return mail($to, $encSubject, $body, $headers);
            }
            return self::smtp($cfg['smtp'] ?? [], $from, $to, $encSubject, $body, $headers);
        } catch (\Throwable $e) {
            error_log('Mailer: ' . $e->getMessage());
            return false;
        }
    }

    private static function smtp(array $c, string $from, string $to, string $subject, string $body, string $headers): bool
    {
        $secure = $c['secure'] ?? 'tls'; // ssl | tls (STARTTLS) | none
        $host = ($secure === 'ssl' ? 'ssl://' : '') . $c['host'];
        $fp = stream_socket_client($host . ':' . ($c['port'] ?? 587), $en, $es, 15);
        if (!$fp) {
            throw new \RuntimeException("SMTP connect failed: $es");
        }
        $read = static function () use ($fp): string {
            $out = '';
            while (($l = fgets($fp, 515)) !== false) {
                $out .= $l;
                if (strlen($l) < 4 || $l[3] === ' ') {
                    break;
                }
            }
            return $out;
        };
        $cmd = static function (string $line, string $expect) use ($fp, $read): void {
            fwrite($fp, $line . "\r\n");
            $r = $read();
            if (!str_starts_with($r, $expect)) {
                throw new \RuntimeException("SMTP: expected $expect, got $r");
            }
        };
        $read();
        $name = gethostname() ?: 'localhost';
        $cmd("EHLO $name", '250');
        if ($secure === 'tls') {
            $cmd('STARTTLS', '220');
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('SMTP STARTTLS failed');
            }
            $cmd("EHLO $name", '250');
        }
        if (!empty($c['user'])) {
            $cmd('AUTH LOGIN', '334');
            $cmd(base64_encode($c['user']), '334');
            $cmd(base64_encode($c['pass']), '235');
        }
        $cmd("MAIL FROM:<$from>", '250');
        $cmd("RCPT TO:<$to>", '250');
        $cmd('DATA', '354');
        $msg = "To: $to\r\nSubject: $subject\r\n$headers\r\nDate: " . date('r') . "\r\n\r\n";
        $msg .= preg_replace('/^\./m', '..', str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body)));
        $cmd($msg . "\r\n.", '250');
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    }
}
