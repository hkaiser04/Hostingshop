<?php
declare(strict_types=1);

namespace App\Services\Provisioning;

use App\Core\{Config, Crypto, DB};
use App\Services\{Catalog, Notify};
use App\Services\Registrar\RegistrarFactory;

/** Orchestrates creating, suspending and removing services on the backends and keeps the state in `services`. */
final class Provisioning
{
    public static function provider(string $type): ?ProviderInterface
    {
        return match ($type) {
            'hosting' => new IspConfigProvider(),
            'vm' => new ProxmoxProvider(),
            'voip' => new VoipProvider(),
            default => null,
        };
    }

    public static function load(int $id): ?array
    {
        $s = DB::one('SELECT * FROM services WHERE id = ?', [$id]);
        if (!$s) {
            return null;
        }
        $s['cfg'] = json_decode((string)$s['config'], true) ?: [];
        $s['data'] = json_decode((string)$s['data'], true) ?: [];
        return $s;
    }

    public static function log(int $serviceId, string $action, bool $ok, string $msg = ''): void
    {
        DB::insert('provisioning_log', ['service_id' => $serviceId, 'action' => $action, 'ok' => $ok ? 1 : 0, 'message' => mb_substr($msg, 0, 2000)]);
    }

    public static function secrets(array $service): array
    {
        $j = Crypto::decrypt($service['secret'] ?? null);
        return $j ? (json_decode($j, true) ?: []) : [];
    }

    private static function dueDate(array $s, ?string $from = null): string
    {
        $d = new \DateTimeImmutable($from ?? 'today');
        $mod = $s['type'] === 'domain'
            ? '+' . max(1, (int)$s['years']) . ' year'
            : ($s['period'] === 'yearly' ? '+1 year' : '+1 month');
        return $d->modify($mod)->format('Y-m-d');
    }

    /** Provision a pending/failed service. Never throws; returns success. */
    public static function activate(int $id): bool
    {
        $s = self::load($id);
        if (!$s || in_array($s['status'], ['active', 'terminated', 'transferring'], true)) {
            return (bool)$s && in_array($s['status'], ['active', 'transferring'], true);
        }
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$s['user_id']]);
        $product = $s['product_id'] ? Catalog::product((int)$s['product_id']) : null;

        if ($s['type'] === 'domain' && ($s['cfg']['mode'] ?? '') === 'transfer') {
            return self::startTransfer($s, $user);
        }

        try {
            if ($s['type'] === 'domain') {
                $domain = (string)$s['cfg']['domain'];
                $res = RegistrarFactory::get()->register($domain, (int)$s['years'], $user);
                $result = ['data' => ['domain' => $domain] + $res, 'secret' => []];
            } else {
                if (!Config::get('provisioning.enabled', true)) {
                    self::log($id, 'create', false, 'Provisioning disabled in config; create manually.');
                    DB::update('services', ['error' => 'Automatic provisioning is disabled', 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$id]);
                    return false;
                }
                $provider = self::provider($s['type']);
                if (!$provider) {
                    throw new \RuntimeException('No provider for type ' . $s['type']);
                }
                $result = $provider->create($s, $user, Catalog::specs($product));
            }
            DB::update('services', [
                'status' => 'active',
                'data' => json_encode($result['data'], JSON_UNESCAPED_UNICODE),
                'secret' => $result['secret'] ? Crypto::encrypt(json_encode($result['secret'])) : null,
                'next_due' => self::dueDate($s),
                'error' => null,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'id = ?', [$id]);
            self::log($id, 'create', true, 'ok');
            Notify::user($user, 'service_ready', ['service' => $s['label'], 'url' => Config::get('app.url') . '/' . ($user['lang'] ?? 'de') . '/account/service/' . $id]);
            return true;
        } catch (\Throwable $e) {
            DB::update('services', ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$id]);
            self::log($id, 'create', false, $e->getMessage());
            Notify::admin('Provisioning failed #' . $id, "Service #$id ({$s['type']}: {$s['label']}) failed:\n" . $e->getMessage());
            return false;
        }
    }

    /**
     * Hand the auth code to the registrar. The transfer then runs for days, so the service goes to "transferring".
     * The code is deleted as soon as the registrar accepted it. If the registrar refuses the request the code is kept,
     * so "activate" in the admin can try again.
     */
    private static function startTransfer(array $s, array $user): bool
    {
        $id = (int)$s['id'];
        $domain = (string)$s['cfg']['domain'];
        try {
            $code = Crypto::decrypt($s['cfg']['auth'] ?? null);
            if (!$code) {
                throw new \RuntimeException('Auth code is missing. The customer has to enter a new one on the service page.');
            }
            $res = RegistrarFactory::get()->transfer($domain, $code, $user);
            $cfg = $s['cfg'];
            unset($cfg['auth']);
            self::saveConfig($id, $cfg);
            DB::update('services', [
                'status' => 'transferring',
                'data' => json_encode(['domain' => $domain, 'mode' => 'transfer', 'started' => gmdate('Y-m-d')] + $res, JSON_UNESCAPED_UNICODE),
                'error' => null, 'updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'id = ?', [$id]);
            self::log($id, 'transfer', true, 'transfer requested');
            Notify::user($user, 'transfer_started', ['domain' => $domain, 'url' => self::serviceUrl($user, $id)]);
            return true;
        } catch (\Throwable $e) {
            DB::update('services', ['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$id]);
            self::log($id, 'transfer', false, $e->getMessage());
            Notify::admin('Transfer failed #' . $id, "Transfer of $domain (service #$id) could not be started:\n" . $e->getMessage());
            return false;
        }
    }

    /** Remove the auth code from the service and from the order item after the registrar took it. */
    private static function saveConfig(int $serviceId, array $cfg): void
    {
        $json = json_encode($cfg, JSON_UNESCAPED_UNICODE);
        DB::update('services', ['config' => $json], 'id = ?', [$serviceId]);
        DB::update('order_items', ['config' => $json], 'service_id = ?', [$serviceId]);
    }

    private static function serviceUrl(array $user, int $id): string
    {
        return Config::get('app.url') . '/' . ($user['lang'] ?? 'de') . '/account/service/' . $id;
    }

    /** Customer entered a new auth code after a failed transfer. Returns false if the service is not in that state. */
    public static function resubmitTransfer(int $id, string $authCode): bool
    {
        $s = self::load($id);
        if (!$s || $s['type'] !== 'domain' || ($s['cfg']['mode'] ?? '') !== 'transfer' || $s['status'] !== 'failed') {
            return false;
        }
        $cfg = $s['cfg'];
        $cfg['auth'] = Crypto::encrypt($authCode);
        self::saveConfig($id, $cfg);
        DB::update('services', ['status' => 'pending', 'error' => null, 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$id]);
        self::log($id, 'transfer', true, 'new auth code submitted by customer');
        return self::activate($id);
    }

    /**
     * Cron: ask the registrar how a running transfer is doing.
     * Returns 'completed' | 'failed' | 'pending'.
     */
    public static function checkTransfer(int $id): string
    {
        $s = self::load($id);
        if (!$s || $s['status'] !== 'transferring') {
            return 'pending';
        }
        $user = DB::one('SELECT * FROM users WHERE id = ?', [$s['user_id']]);
        $domain = (string)$s['cfg']['domain'];
        try {
            $state = RegistrarFactory::get()->transferStatus($domain);
        } catch (\Throwable $e) {
            self::log($id, 'transfer', false, 'status check: ' . $e->getMessage());
            return 'pending';
        }
        if ($state === 'completed') {
            DB::update('services', [
                'status' => 'active', 'next_due' => self::dueDate($s), 'error' => null, 'updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'id = ?', [$id]);
            self::log($id, 'transfer', true, 'transfer completed');
            Notify::user($user, 'service_ready', ['service' => $s['label'], 'url' => self::serviceUrl($user, $id)]);
        } elseif ($state === 'failed') {
            DB::update('services', [
                'status' => 'failed', 'error' => 'Transfer was rejected or cancelled', 'updated_at' => gmdate('Y-m-d H:i:s'),
            ], 'id = ?', [$id]);
            self::log($id, 'transfer', false, 'transfer rejected or cancelled');
            Notify::user($user, 'transfer_failed', ['domain' => $domain, 'url' => self::serviceUrl($user, $id)]);
            Notify::admin('Transfer rejected #' . $id, "The transfer of $domain (service #$id) was rejected or cancelled. The customer was asked for a new auth code.");
        } elseif (empty($s['data']['stuck_notified']) && strtotime((string)$s['created_at']) < strtotime('-10 days')) {
            $s['data']['stuck_notified'] = 1;
            DB::update('services', ['data' => json_encode($s['data'], JSON_UNESCAPED_UNICODE)], 'id = ?', [$id]);
            Notify::admin('Transfer still open #' . $id, "The transfer of $domain (service #$id) has been running for more than 10 days. Please check it at the registrar.");
        }
        return $state;
    }

    /** suspend | unsuspend | terminate */
    public static function action(int $id, string $action): bool
    {
        $s = self::load($id);
        if (!$s || !in_array($action, ['suspend', 'unsuspend', 'terminate'], true)) {
            return false;
        }
        try {
            if ($s['type'] !== 'domain' && Config::get('provisioning.enabled', true) && $s['data']) {
                $p = self::provider($s['type']);
                $p?->$action($s);
            }
            $status = ['suspend' => 'suspended', 'unsuspend' => 'active', 'terminate' => 'terminated'][$action];
            DB::update('services', ['status' => $status, 'error' => null, 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$id]);
            self::log($id, $action, true, 'ok');
            return true;
        } catch (\Throwable $e) {
            DB::update('services', ['error' => mb_substr($e->getMessage(), 0, 500), 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$id]);
            self::log($id, $action, false, $e->getMessage());
            return false;
        }
    }

    /** Called when a renewal order is paid. */
    public static function renew(int $id): void
    {
        $s = self::load($id);
        if (!$s) {
            return;
        }
        try {
            if ($s['type'] === 'domain') {
                RegistrarFactory::get()->renew((string)$s['cfg']['domain'], (int)$s['years']);
            }
            $base = max((string)$s['next_due'], date('Y-m-d'));
            DB::update('services', ['next_due' => self::dueDate($s, $base), 'updated_at' => gmdate('Y-m-d H:i:s')], 'id = ?', [$id]);
            self::log($id, 'renew', true, 'ok');
            if ($s['status'] === 'suspended') {
                self::action($id, 'unsuspend');
            }
        } catch (\Throwable $e) {
            self::log($id, 'renew', false, $e->getMessage());
            Notify::admin('Renewal failed #' . $id, "Renewal of service #$id ({$s['label']}) failed:\n" . $e->getMessage());
        }
    }
}
