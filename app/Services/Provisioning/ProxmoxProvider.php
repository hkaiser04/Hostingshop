<?php
declare(strict_types=1);

namespace App\Services\Provisioning;

use App\Core\{Config, Crypto, DB, Http};

/**
 * Proxmox VE API (API token auth). Clones a cloud-init template and configures it.
 * Token needs privileges: VM.Allocate, VM.Clone, VM.Config.*, VM.PowerMgmt, Datastore.AllocateSpace, Sys.Audit.
 */
final class ProxmoxProvider implements ProviderInterface
{
    private Http $http;

    public function __construct()
    {
        $this->http = new Http((bool)Config::get('proxmox.verify_tls', true), 40);
    }

    private function call(string $method, string $path, array $params = []): mixed
    {
        $url = rtrim((string)Config::get('proxmox.host'), '/') . '/api2/json' . $path;
        $headers = ['Authorization: PVEAPIToken=' . Config::get('proxmox.token_id') . '=' . Config::get('proxmox.token_secret')];
        if ($method === 'GET' && $params) {
            $url .= '?' . http_build_query($params);
            $params = [];
        }
        $r = $this->http->request($method, $url, $params ?: null, $headers);
        if ($r['status'] >= 400) {
            $msg = is_array($r['json']) ? json_encode($r['json']['errors'] ?? $r['json']['message'] ?? $r['body']) : $r['body'];
            throw new \RuntimeException("Proxmox $method $path: HTTP {$r['status']} " . substr((string)$msg, 0, 300));
        }
        return $r['json']['data'] ?? null;
    }

    private function waitTask(string $upid, int $timeout = 300): void
    {
        $node = (string)Config::get('proxmox.node');
        $until = time() + $timeout;
        while (time() < $until) {
            $s = $this->call('GET', "/nodes/$node/tasks/" . rawurlencode($upid) . '/status');
            if (($s['status'] ?? '') === 'stopped') {
                if (($s['exitstatus'] ?? '') !== 'OK') {
                    throw new \RuntimeException('Proxmox task failed: ' . ($s['exitstatus'] ?? 'unknown'));
                }
                return;
            }
            sleep(2);
        }
        throw new \RuntimeException('Proxmox task timeout');
    }

    private function nextIp(): array
    {
        $p = Config::get('proxmox.ip_pool');
        $start = ip2long($p['start']);
        $end = ip2long($p['end']);
        $used = [];
        foreach (DB::all("SELECT data FROM services WHERE type = 'vm' AND status != 'terminated'") as $row) {
            $d = json_decode((string)$row['data'], true);
            if (!empty($d['ip'])) {
                $used[ip2long($d['ip'])] = true;
            }
        }
        for ($i = $start; $i <= $end; $i++) {
            if (!isset($used[$i])) {
                return [long2ip($i), (int)$p['prefix'], (string)$p['gateway']];
            }
        }
        throw new \RuntimeException('IP pool exhausted');
    }

    public function create(array $service, array $user, array $specs): array
    {
        $node = (string)Config::get('proxmox.node');
        $templates = (array)Config::get('proxmox.templates', []);
        $os = (string)($service['cfg']['os'] ?? array_key_first($templates));
        if (!isset($templates[$os])) {
            throw new \RuntimeException("Unknown OS template: $os");
        }
        $tpl = (int)$templates[$os];

        $hostname = strtolower((string)preg_replace('/[^a-z0-9-]/i', '', (string)($service['cfg']['hostname'] ?? '')));
        $hostname = $hostname !== '' ? substr($hostname, 0, 40) : 'vm' . $service['id'];

        $cores = (int)($specs['cores'] ?? 1);
        $ram = (int)($specs['ram_mb'] ?? 1024);
        $disk = (int)($specs['disk_gb'] ?? 20);

        $vmid = (int)$this->call('GET', '/cluster/nextid');
        $upid = (string)$this->call('POST', "/nodes/$node/qemu/$tpl/clone", [
            'newid' => $vmid,
            'name' => $hostname,
            'full' => 1,
            'storage' => Config::get('proxmox.storage'),
            'description' => 'Customer #' . $user['id'] . ' / service #' . $service['id'],
        ]);
        $this->waitTask($upid);

        $password = Crypto::password(20);
        $ip = null;
        $net = Config::get('proxmox.ip_mode') === 'pool' ? $this->nextIp() : null;
        $ipconfig = 'ip=dhcp';
        if ($net) {
            [$ip, $prefix, $gw] = $net;
            $ipconfig = "ip=$ip/$prefix,gw=$gw";
        }
        $netdev = 'virtio,bridge=' . Config::get('proxmox.bridge', 'vmbr0');
        if ($vlan = Config::get('proxmox.vlan')) {
            $netdev .= ',tag=' . (int)$vlan;
        }

        $this->call('POST', "/nodes/$node/qemu/$vmid/config", [
            'cores' => $cores,
            'memory' => $ram,
            'ciuser' => Config::get('proxmox.default_user', 'admin'),
            'cipassword' => $password,
            'ipconfig0' => $ipconfig,
            'nameserver' => Config::get('proxmox.nameserver', '1.1.1.1'),
            'net0' => $netdev,
            'onboot' => 1,
            'agent' => 1,
        ]);

        // Grow the cloned system disk to the plan size (template disk is smaller).
        try {
            $this->call('PUT', "/nodes/$node/qemu/$vmid/resize", ['disk' => 'scsi0', 'size' => $disk . 'G']);
        } catch (\Throwable $e) {
            error_log('Proxmox resize: ' . $e->getMessage());
        }

        $this->call('POST', "/nodes/$node/qemu/$vmid/status/start");

        return [
            'data' => [
                'vmid' => $vmid,
                'node' => $node,
                'hostname' => $hostname,
                'os' => $os,
                'ip' => $ip,
                'ip_mode' => $ip ? 'static' : 'dhcp',
                'username' => Config::get('proxmox.default_user', 'admin'),
                'cores' => $cores, 'ram_mb' => $ram, 'disk_gb' => $disk,
            ],
            'secret' => ['password' => $password],
        ];
    }

    private function vmPath(array $service): string
    {
        $d = $service['data'];
        if (empty($d['vmid'])) {
            throw new \RuntimeException('Service has no VMID');
        }
        return '/nodes/' . ($d['node'] ?? Config::get('proxmox.node')) . '/qemu/' . (int)$d['vmid'];
    }

    public function suspend(array $service): void
    {
        $this->call('POST', $this->vmPath($service) . '/status/stop');
    }

    public function unsuspend(array $service): void
    {
        $this->call('POST', $this->vmPath($service) . '/status/start');
    }

    public function terminate(array $service): void
    {
        $path = $this->vmPath($service);
        try {
            $this->call('POST', $path . '/status/stop');
            sleep(3);
        } catch (\Throwable) {
            // already stopped
        }
        $this->call('DELETE', $path . '?purge=1&destroy-unreferenced-disks=1');
    }
}
