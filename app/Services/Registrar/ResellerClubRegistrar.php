<?php
declare(strict_types=1);

namespace App\Services\Registrar;

use App\Core\{Config, Crypto, DB, Http};

/**
 * ResellerClub / LogicBoxes HTTP API. Test against their demo environment first
 * (set registrar.resellerclub.base to https://test.httpapi.com/api).
 * Some TLDs (.at, .de, .eu ...) need extra contact attributes; see the TODO in contactParams().
 */
final class ResellerClubRegistrar implements RegistrarInterface
{
    private Http $http;

    public function __construct()
    {
        $this->http = new Http();
    }

    private function call(string $method, string $path, array $params = []): mixed
    {
        $c = Config::get('registrar.resellerclub');
        $params = ['auth-userid' => $c['auth_userid'], 'api-key' => $c['api_key']] + $params;
        $url = rtrim($c['base'], '/') . '/' . $path;
        $r = $method === 'GET'
            ? $this->http->request('GET', $url . '?' . http_build_query($params))
            : $this->http->request('POST', $url, $params);
        $j = $r['json'];
        if ($r['status'] >= 400 || (is_array($j) && (($j['status'] ?? '') === 'ERROR' || isset($j['error'])))) {
            throw new \RuntimeException('ResellerClub: ' . ($j['message'] ?? $j['error'] ?? $r['body']));
        }
        return $j ?? $r['body'];
    }

    public function isAvailable(string $domain): ?bool
    {
        [$name, $tld] = $this->split($domain);
        $j = $this->call('GET', 'domains/available.json', ['domain-name' => $name, 'tlds' => $tld]);
        $s = $j[$domain]['status'] ?? null;
        return $s === null ? null : $s === 'available';
    }

    private function split(string $domain): array
    {
        $p = explode('.', $domain, 2);
        return [$p[0], $p[1] ?? ''];
    }

    /** Create (once per user) the ResellerClub customer + contact and cache ids on the user. */
    private function ensureAccount(array $user): array
    {
        $ref = json_decode((string)($user['registrar_ref'] ?? ''), true) ?: [];
        if (!empty($ref['rc_customer']) && !empty($ref['rc_contact'])) {
            return [(int)$ref['rc_customer'], (int)$ref['rc_contact']];
        }
        $pw = Crypto::password(16);
        $cust = $this->call('POST', 'customers/v2/signup.json', [
            'username' => $user['email'], 'passwd' => $pw, 'name' => $user['name'],
            'company' => $user['company'] ?: 'N/A', 'address-line-1' => $user['street'] ?: 'N/A',
            'city' => $user['city'] ?: 'N/A', 'state' => 'N/A', 'country' => $user['country'],
            'zipcode' => $user['zip'] ?: '0000', 'phone-cc' => '43', 'phone' => preg_replace('/\D/', '', (string)$user['phone']) ?: '0000000000',
            'lang-pref' => 'en',
        ]);
        $customerId = (int)(is_array($cust) ? ($cust['customerid'] ?? 0) : $cust);
        $contact = $this->call('POST', 'contacts/add.json', $this->contactParams($user) + ['customer-id' => $customerId, 'type' => 'Contact']);
        $contactId = (int)(is_array($contact) ? ($contact['contactid'] ?? 0) : $contact);
        $ref += ['rc_customer' => $customerId, 'rc_contact' => $contactId];
        DB::update('users', ['registrar_ref' => json_encode($ref)], 'id = ?', [$user['id']]);
        return [$customerId, $contactId];
    }

    private function contactParams(array $user): array
    {
        // TODO: TLD-specific attributes (e.g. .at/.de need none, .eu needs country of citizenship, .us purpose).
        return [
            'name' => $user['name'], 'company' => $user['company'] ?: 'N/A', 'email' => $user['email'],
            'address-line-1' => $user['street'] ?: 'N/A', 'city' => $user['city'] ?: 'N/A', 'state' => 'N/A',
            'country' => $user['country'], 'zipcode' => $user['zip'] ?: '0000',
            'phone-cc' => '43', 'phone' => preg_replace('/\D/', '', (string)$user['phone']) ?: '0000000000',
        ];
    }

    public function register(string $domain, int $years, array $user): array
    {
        [$cust, $contact] = $this->ensureAccount($user);
        $ns = (array)Config::get('registrar.nameservers', []);
        $res = $this->call('POST', 'domains/register.json', [
            'domain-name' => $domain, 'years' => $years, 'customer-id' => $cust,
            'reg-contact-id' => $contact, 'admin-contact-id' => $contact, 'tech-contact-id' => $contact, 'billing-contact-id' => $contact,
            'invoice-option' => 'NoInvoice', 'ns' => $ns,
        ]);
        return ['registrar' => 'resellerclub', 'order_id' => $res['entityid'] ?? null, 'status' => $res['status'] ?? null];
    }

    public function renew(string $domain, int $years): void
    {
        $o = $this->call('GET', 'domains/orderid.json', ['domain-name' => $domain]);
        $this->call('POST', 'domains/renew.json', [
            'order-id' => (int)$o, 'years' => $years, 'exp-date' => time(), 'invoice-option' => 'NoInvoice',
        ]);
    }

    /** POST domains/transfer.json. The domain stays with the old registrar until the transfer is approved. */
    public function transfer(string $domain, string $authCode, array $user): array
    {
        [$cust, $contact] = $this->ensureAccount($user);
        $res = $this->call('POST', 'domains/transfer.json', [
            'domain-name' => $domain, 'auth-code' => $authCode, 'customer-id' => $cust,
            'reg-contact-id' => $contact, 'admin-contact-id' => $contact, 'tech-contact-id' => $contact, 'billing-contact-id' => $contact,
            'invoice-option' => 'NoInvoice', 'ns' => (array)Config::get('registrar.nameservers', []),
        ]);
        return ['registrar' => 'resellerclub', 'order_id' => $res['entityid'] ?? null, 'status' => $res['status'] ?? null];
    }

    /** Once the transfer is done the domain has an order id and the order is Active. Verify against your account's API first. */
    public function transferStatus(string $domain): string
    {
        try {
            $o = $this->call('GET', 'domains/orderid.json', ['domain-name' => $domain]);
            $d = $this->call('GET', 'domains/details.json', ['order-id' => (int)$o, 'options' => 'OrderDetails']);
        } catch (\RuntimeException) {
            return 'pending'; // not in the account yet
        }
        $status = strtolower((string)($d['currentstatus'] ?? ''));
        if ($status === 'active') {
            return 'completed';
        }
        return in_array($status, ['transferrejected', 'transfercancelled', 'deleted'], true) ? 'failed' : 'pending';
    }
}
