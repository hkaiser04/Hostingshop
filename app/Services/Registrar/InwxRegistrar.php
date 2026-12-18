<?php
declare(strict_types=1);

namespace App\Services\Registrar;

use App\Core\{Config, DB, Http};

/**
 * INWX DomRobot JSON-RPC API. Use the OTE test system first: https://api.ote.domrobot.com/jsonrpc/
 * TLD specific requirements (.at / .de / .eu) may need extra contact data; adapt contactParams().
 */
final class InwxRegistrar implements RegistrarInterface
{
    private Http $http;
    private bool $loggedIn = false;

    public function __construct()
    {
        $this->http = new Http(true, 30, true); // cookie jar keeps the API session
    }

    private function rpc(string $method, array $params = []): array
    {
        $c = Config::get('registrar.inwx');
        $r = $this->http->request('POST', $c['endpoint'], json_encode(['method' => $method, 'params' => $params]), ['Content-Type: application/json']);
        $j = $r['json'];
        if (!is_array($j) || ($j['code'] ?? 0) >= 2000) {
            throw new \RuntimeException('INWX ' . $method . ': ' . (is_array($j) ? ($j['msg'] ?? '') . ' ' . json_encode($j['resData'] ?? '') : 'HTTP ' . $r['status']));
        }
        return $j['resData'] ?? [];
    }

    private function login(): void
    {
        if (!$this->loggedIn) {
            $c = Config::get('registrar.inwx');
            $this->rpc('account.login', ['user' => $c['user'], 'pass' => $c['pass']]);
            $this->loggedIn = true;
        }
    }

    public function isAvailable(string $domain): ?bool
    {
        $this->login();
        $res = $this->rpc('domain.check', ['domain' => $domain]);
        $s = $res['domain'][0]['status'] ?? null;
        return $s === null ? null : str_contains(strtolower((string)$s), 'free');
    }

    private function ensureContact(array $user): int
    {
        $ref = json_decode((string)($user['registrar_ref'] ?? ''), true) ?: [];
        if (!empty($ref['inwx_contact'])) {
            return (int)$ref['inwx_contact'];
        }
        $res = $this->rpc('contact.create', $this->contactParams($user));
        $id = (int)($res['id'] ?? 0);
        $ref['inwx_contact'] = $id;
        DB::update('users', ['registrar_ref' => json_encode($ref)], 'id = ?', [$user['id']]);
        return $id;
    }

    private function contactParams(array $user): array
    {
        $phone = preg_replace('/[^\d+]/', '', (string)$user['phone']);
        return [
            'type' => $user['company'] ? 'ORG' : 'PERSON',
            'name' => $user['name'],
            'org' => (string)$user['company'],
            'street' => $user['street'] ?: 'N/A',
            'city' => $user['city'] ?: 'N/A',
            'pc' => $user['zip'] ?: '0000',
            'cc' => $user['country'],
            'voice' => $phone ?: '+43.10000000',
            'email' => $user['email'],
        ];
    }

    public function register(string $domain, int $years, array $user): array
    {
        $this->login();
        $contact = $this->ensureContact($user);
        $res = $this->rpc('domain.create', [
            'domain' => $domain,
            'period' => $years . 'Y',
            'registrant' => $contact, 'admin' => $contact, 'tech' => $contact, 'billing' => $contact,
            'ns' => (array)Config::get('registrar.nameservers', []),
        ]);
        return ['registrar' => 'inwx', 'roid' => $res['roId'] ?? null];
    }

    public function renew(string $domain, int $years): void
    {
        $this->login();
        $info = $this->rpc('domain.info', ['domain' => $domain]);
        $exp = substr((string)($info['exDate']['date'] ?? $info['exDate'] ?? ''), 0, 10);
        $this->rpc('domain.renew', ['domain' => $domain, 'period' => $years . 'Y', 'expiration' => $exp]);
    }

    public function transfer(string $domain, string $authCode, array $user): array
    {
        $this->login();
        $contact = $this->ensureContact($user);
        $res = $this->rpc('domain.transfer', [
            'domain' => $domain, 'authCode' => $authCode,
            'registrant' => $contact, 'admin' => $contact, 'tech' => $contact, 'billing' => $contact,
            'ns' => (array)Config::get('registrar.nameservers', []),
        ]);
        return ['registrar' => 'inwx', 'roid' => $res['roId'] ?? null];
    }

    /** Until the transfer is through, domain.info does not find the domain in our account. Verify against OTE first. */
    public function transferStatus(string $domain): string
    {
        $this->login();
        try {
            $info = $this->rpc('domain.info', ['domain' => $domain]);
        } catch (\RuntimeException) {
            return 'pending';
        }
        $status = strtoupper((string)($info['status'] ?? ''));
        if ($status === 'OK') {
            return 'completed';
        }
        return str_contains($status, 'REJECT') || str_contains($status, 'CANCEL') ? 'failed' : 'pending';
    }
}
