<?php
declare(strict_types=1);

namespace App\Services\Provisioning;

use App\Core\{Config, Crypto, Http};
use PDO;

/**
 * SIP trunks. Two drivers:
 *  - pjsip_realtime: writes Asterisk PJSIP realtime tables (ps_aors, ps_auths, ps_endpoints).
 *  - webhook: POSTs JSON to your own voice platform (Kamailio, FreeSWITCH, carrier API ...).
 */
final class VoipProvider implements ProviderInterface
{
    private function pdo(): PDO
    {
        $c = Config::get('voip.realtime_db');
        return new PDO($c['dsn'], $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    private function webhook(string $action, array $payload): array
    {
        $w = Config::get('voip.webhook');
        $r = (new Http())->request(
            'POST',
            $w['url'],
            json_encode(['action' => $action] + $payload),
            ['Content-Type: application/json', 'Authorization: Bearer ' . $w['token']]
        );
        if ($r['status'] >= 400) {
            throw new \RuntimeException('VoIP webhook HTTP ' . $r['status']);
        }
        return is_array($r['json']) ? $r['json'] : [];
    }

    public function create(array $service, array $user, array $specs): array
    {
        $channels = (int)($specs['channels'] ?? 2);
        $trunkId = 'trk' . str_pad((string)$service['id'], 5, '0', STR_PAD_LEFT);
        $secret = Crypto::password(24);
        $driver = Config::get('voip.driver', 'none');

        $data = [
            'trunk_id' => $trunkId,
            'username' => $trunkId,
            'sip_host' => Config::get('voip.sip_host'),
            'channels' => $channels,
            'codecs' => 'alaw,ulaw,g722',
        ];

        if ($driver === 'pjsip_realtime') {
            $db = $this->pdo();
            $db->beginTransaction();
            try {
                $db->prepare('INSERT INTO ps_aors (id, max_contacts, remove_existing) VALUES (?, 1, "yes")')->execute([$trunkId]);
                $db->prepare('INSERT INTO ps_auths (id, auth_type, username, password) VALUES (?, "userpass", ?, ?)')
                    ->execute([$trunkId, $trunkId, $secret]);
                $db->prepare(
                    'INSERT INTO ps_endpoints (id, transport, aors, auth, context, disallow, allow, direct_media, device_state_busy_at, callerid)
                     VALUES (?, "transport-udp", ?, ?, ?, "all", "alaw,ulaw,g722", "no", ?, ?)'
                )->execute([$trunkId, $trunkId, $trunkId, Config::get('voip.context', 'from-trunk'), $channels, $trunkId]);
                $db->commit();
            } catch (\Throwable $e) {
                $db->rollBack();
                throw $e;
            }
        } elseif ($driver === 'webhook') {
            $res = $this->webhook('create', ['trunk_id' => $trunkId, 'password' => $secret, 'channels' => $channels, 'customer_id' => $user['id']]);
            $data += array_intersect_key($res, array_flip(['sip_host', 'port', 'ip_auth']));
        } else {
            throw new \RuntimeException('VoIP driver is set to "none"');
        }

        return ['data' => $data, 'secret' => ['password' => $secret]];
    }

    public function suspend(array $service): void
    {
        $this->setActive($service, false);
    }

    public function unsuspend(array $service): void
    {
        $this->setActive($service, true);
    }

    private function setActive(array $service, bool $on): void
    {
        $id = (string)($service['data']['trunk_id'] ?? '');
        if ($id === '') {
            return;
        }
        $driver = Config::get('voip.driver');
        if ($driver === 'pjsip_realtime') {
            // Blocking: set max_contacts 0 (no registration possible) and restore it later.
            $this->pdo()->prepare('UPDATE ps_aors SET max_contacts = ? WHERE id = ?')->execute([$on ? 1 : 0, $id]);
            $this->pdo()->prepare('UPDATE ps_endpoints SET context = ? WHERE id = ?')
                ->execute([$on ? Config::get('voip.context', 'from-trunk') : 'suspended', $id]);
        } elseif ($driver === 'webhook') {
            $this->webhook($on ? 'unsuspend' : 'suspend', ['trunk_id' => $id]);
        }
    }

    public function terminate(array $service): void
    {
        $id = (string)($service['data']['trunk_id'] ?? '');
        if ($id === '') {
            return;
        }
        $driver = Config::get('voip.driver');
        if ($driver === 'pjsip_realtime') {
            $db = $this->pdo();
            foreach (['ps_endpoints', 'ps_auths', 'ps_aors'] as $t) {
                $db->prepare("DELETE FROM $t WHERE id = ?")->execute([$id]);
            }
        } elseif ($driver === 'webhook') {
            $this->webhook('terminate', ['trunk_id' => $id]);
        }
    }
}
