<?php
declare(strict_types=1);

namespace App\Services\Provisioning;

use App\Core\{Config, Crypto, Http};

/**
 * ISPConfig 3 remote JSON API.
 * Enable under System > Remote Users (functions: Client, Sites, Databases, FTP) and allow this server's IP.
 */
final class IspConfigProvider implements ProviderInterface
{
    private Http $http;
    private ?string $sid = null;

    public function __construct()
    {
        $this->http = new Http((bool)Config::get('ispconfig.verify_tls', true));
    }

    private function call(string $fn, array $params = []): mixed
    {
        $url = Config::get('ispconfig.url') . '?' . $fn;
        $r = $this->http->request('POST', $url, json_encode($params), ['Content-Type: application/json']);
        $j = $r['json'];
        if (!is_array($j) || ($j['code'] ?? '') !== 'ok') {
            $msg = is_array($j) ? ($j['message'] ?? 'unknown error') : 'HTTP ' . $r['status'];
            throw new \RuntimeException("ISPConfig $fn: $msg");
        }
        return $j['response'] ?? null;
    }

    private function login(): string
    {
        return $this->sid ??= (string)$this->call('login', [
            'username' => Config::get('ispconfig.user'),
            'password' => Config::get('ispconfig.pass'),
        ]);
    }

    public function create(array $service, array $user, array $specs): array
    {
        $sid = $this->login();
        $cfg = $service['cfg'];
        $domain = strtolower(trim((string)($cfg['domain'] ?? '')));
        if ($domain === '' || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $domain)) {
            throw new \RuntimeException('Invalid domain for hosting package: ' . $domain);
        }
        $serverId = (int)Config::get('ispconfig.server_id', 1);

        $username = 'c' . $service['user_id'] . 's' . $service['id'];
        $panelPass = Crypto::password(18);
        $ftpPass = Crypto::password(18);

        $clientId = $this->call('client_add', [
            'session_id' => $sid,
            'reseller_id' => 0,
            'params' => [
                'company_name' => (string)($user['company'] ?? ''),
                'contact_name' => $user['name'],
                'customer_no' => 'C' . $user['id'],
                'username' => $username,
                'password' => $panelPass,
                'email' => $user['email'],
                'street' => (string)$user['street'],
                'zip' => (string)$user['zip'],
                'city' => (string)$user['city'],
                'country' => $user['country'],
                'language' => Config::get('ispconfig.default_language', 'de'),
                'usertheme' => 'default',
                'default_webserver' => $serverId,
                'default_mailserver' => $serverId,
                'default_dbserver' => $serverId,
                'default_dnsserver' => $serverId,
                'limit_web_domain' => (int)($specs['domains'] ?? 1),
                'limit_web_subdomain' => -1,
                'limit_web_aliasdomain' => -1,
                'limit_web_quota' => (int)($specs['web_quota_mb'] ?? 1000),
                'limit_traffic_quota' => (int)(($specs['traffic_gb'] ?? 100) * 1024),
                'limit_database' => (int)($specs['databases'] ?? 1),
                'limit_mailbox' => (int)($specs['mailboxes'] ?? 5),
                'limit_mailquota' => (int)($specs['mailbox_quota_mb'] ?? 1000),
                'limit_mail_domain' => (int)($specs['domains'] ?? 1),
                'limit_ftp_user' => (int)($specs['ftp'] ?? 2),
                'limit_cron' => (int)($specs['cron'] ?? 5),
                'limit_ssl' => 'y',
                'limit_ssl_letsencrypt' => 'y',
                'limit_shell_user' => 0,
                'web_php_options' => 'php-fpm',
                'limit_cron_type' => 'url',
            ],
        ]);
        $clientId = (int)$clientId;

        $webId = (int)$this->call('sites_web_domain_add', [
            'session_id' => $sid,
            'client_id' => $clientId,
            'params' => [
                'server_id' => $serverId,
                'ip_address' => Config::get('ispconfig.ip_address', '*'),
                'domain' => $domain,
                'type' => 'vhost',
                'parent_domain_id' => 0,
                'vhost_type' => 'name',
                'hd_quota' => (int)($specs['web_quota_mb'] ?? 1000),
                'traffic_quota' => (int)(($specs['traffic_gb'] ?? 100) * 1024),
                'allow_override' => 'All',
                'pm_max_children' => 10,
                'pm_start_servers' => 2,
                'pm_min_spare_servers' => 1,
                'pm_max_spare_servers' => 5,
                'php' => Config::get('ispconfig.php_mode', 'php-fpm'),
                'ssl' => 'y',
                'ssl_letsencrypt' => 'y',
                'subdomain' => 'www',
                'active' => 'y',
            ],
        ]);

        // FTP user bound to the new site
        $ftpUser = $username . '_ftp';
        try {
            $webInfo = $this->call('sites_web_domain_get', ['session_id' => $sid, 'primary_id' => $webId]);
            $this->call('sites_ftp_user_add', [
                'session_id' => $sid,
                'client_id' => $clientId,
                'params' => [
                    'server_id' => $serverId,
                    'parent_domain_id' => $webId,
                    'username' => $ftpUser,
                    'password' => $ftpPass,
                    'quota_size' => -1,
                    'active' => 'y',
                    'uid' => $webInfo['system_user'] ?? '',
                    'gid' => $webInfo['system_group'] ?? '',
                    'dir' => $webInfo['document_root'] ?? '',
                ],
            ]);
        } catch (\Throwable $e) {
            // Site exists; FTP can be created manually. Do not fail the whole order.
            error_log('ISPConfig FTP user: ' . $e->getMessage());
            $ftpUser = '';
        }

        $host = (string)parse_url((string)Config::get('ispconfig.url'), PHP_URL_HOST);
        return [
            'data' => [
                'domain' => $domain,
                'client_id' => $clientId,
                'web_id' => $webId,
                'panel_url' => 'https://' . $host . ':8080/',
                'panel_user' => $username,
                'ftp_host' => $host,
                'ftp_user' => $ftpUser,
            ],
            'secret' => ['panel_password' => $panelPass, 'ftp_password' => $ftpUser ? $ftpPass : ''],
        ];
    }

    private function setLocked(array $service, bool $lock): void
    {
        $sid = $this->login();
        $d = $service['data'];
        if (empty($d['client_id'])) {
            throw new \RuntimeException('Service has no ISPConfig client id');
        }
        $this->call('client_update', [
            'session_id' => $sid,
            'client_id' => (int)$d['client_id'],
            'reseller_id' => 0,
            'params' => ['locked' => $lock ? 'y' : 'n', 'canceled' => 'n'],
        ]);
        if (!empty($d['web_id'])) {
            $this->call('sites_web_domain_set_status', [
                'session_id' => $sid,
                'primary_id' => (int)$d['web_id'],
                'status' => $lock ? 'inactive' : 'active',
            ]);
        }
    }

    public function suspend(array $service): void
    {
        $this->setLocked($service, true);
    }

    public function unsuspend(array $service): void
    {
        $this->setLocked($service, false);
    }

    public function terminate(array $service): void
    {
        $sid = $this->login();
        $id = (int)($service['data']['client_id'] ?? 0);
        if ($id > 0) {
            $this->call('client_delete_everything', ['session_id' => $sid, 'client_id' => $id]);
        }
    }

    public function __destruct()
    {
        if ($this->sid) {
            try {
                $this->call('logout', ['session_id' => $this->sid]);
            } catch (\Throwable) {
            }
        }
    }
}
