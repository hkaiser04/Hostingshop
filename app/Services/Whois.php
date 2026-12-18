<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Http;

/**
 * Domain lookup. RDAP first (structured JSON from the registry, found via the IANA bootstrap file),
 * classic WHOIS on port 43 as a fallback for endings without RDAP or when the RDAP server fails.
 * Results are cached for 10 minutes so repeated lookups are instant and registries are not hammered.
 */
final class Whois
{
    private const TTL = 600;

    /**
     * @return array{domain:string, source?:string, registered?:?bool, registrar?:?string, registrant?:?string,
     *               created?:?string, expires?:?string, updated?:?string, status?:array, nameservers?:array,
     *               server?:?string, raw?:?string, cached?:bool, error?:bool}
     */
    public static function lookup(string $domain): array
    {
        $file = self::cacheFile('whois-' . sha1($domain));
        $hit = self::readCache($file, self::TTL);
        if ($hit !== null) {
            $hit['cached'] = true;
            return $hit;
        }
        $res = null;
        try {
            $res = self::viaRdap($domain);
        } catch (\Throwable $e) {
            error_log('rdap ' . $domain . ': ' . $e->getMessage());
        }
        if ($res === null) {
            try {
                $res = self::viaWhois($domain);
            } catch (\Throwable $e) {
                error_log('whois ' . $domain . ': ' . $e->getMessage());
            }
        }
        if ($res === null) {
            return ['domain' => $domain, 'error' => true]; // not cached, so the next try asks again
        }
        self::writeCache($file, $res);
        return $res;
    }

    // ------------------------------------------------------------------ RDAP

    private static function viaRdap(string $domain): ?array
    {
        $tld = substr($domain, (int)strrpos($domain, '.') + 1);
        $base = self::rdapBase($tld);
        if ($base === null || !self::publicHost((string)parse_url($base, PHP_URL_HOST))) {
            return null;
        }
        $r = (new Http(true, 8))->request('GET', $base . 'domain/' . rawurlencode($domain), null, [
            'Accept: application/rdap+json, application/json', 'User-Agent: hostingshop-whois/1.0',
        ]);
        if ($r['status'] === 404) {
            return array_replace(self::blank($domain, 'rdap'), ['registered' => false]);
        }
        if ($r['status'] === 200 && is_array($r['json'])) {
            return self::parseRdap($r['json'], $domain);
        }
        return null; // rate limited, 5xx, redirect ...: let WHOIS try
    }

    private static function rdapBase(string $tld): ?string
    {
        $file = self::cacheFile('rdap-dns');
        $data = self::readCache($file, 86400);
        if ($data === null) {
            try {
                $r = (new Http(true, 8))->request('GET', 'https://data.iana.org/rdap/dns.json', null, ['Accept: application/json']);
                if ($r['status'] === 200 && isset($r['json']['services'])) {
                    $data = $r['json'];
                    self::writeCache($file, $data);
                }
            } catch (\Throwable $e) {
                error_log('rdap bootstrap: ' . $e->getMessage());
            }
            $data ??= self::readCache($file, PHP_INT_MAX); // stale copy is better than none
        }
        foreach ($data['services'] ?? [] as $svc) {
            if (in_array($tld, $svc[0] ?? [], true)) {
                foreach ($svc[1] ?? [] as $u) {
                    if (str_starts_with((string)$u, 'https://')) {
                        return rtrim((string)$u, '/') . '/';
                    }
                }
            }
        }
        return null;
    }

    public static function parseRdap(array $j, string $domain): array
    {
        $ev = [];
        foreach ($j['events'] ?? [] as $e) {
            if (isset($e['eventAction'], $e['eventDate'])) {
                $ev[strtolower((string)$e['eventAction'])] = (string)$e['eventDate'];
            }
        }
        $ns = [];
        foreach ($j['nameservers'] ?? [] as $n) {
            if (!empty($n['ldhName'])) {
                $ns[] = strtolower((string)$n['ldhName']);
            }
        }
        $registrar = $registrant = null;
        foreach ($j['entities'] ?? [] as $en) {
            $roles = (array)($en['roles'] ?? []);
            $name = self::vcardName($en['vcardArray'] ?? null);
            if (in_array('registrar', $roles, true) && $name) {
                $registrar = $name;
            }
            if (in_array('registrant', $roles, true) && $name && !preg_match('/redact|privacy|withheld|not disclosed/i', $name)) {
                $registrant = $name;
            }
        }
        return array_replace(self::blank($domain, 'rdap'), [
            'registered' => true,
            'registrar' => $registrar,
            'registrant' => $registrant,
            'created' => self::day($ev['registration'] ?? null),
            'expires' => self::day($ev['expiration'] ?? null),
            'updated' => self::day($ev['last changed'] ?? null),
            'status' => array_values(array_map('strval', (array)($j['status'] ?? []))),
            'nameservers' => array_values(array_unique($ns)),
        ]);
    }

    private static function vcardName(mixed $v): ?string
    {
        $org = $fn = null;
        foreach ($v[1] ?? [] as $prop) {
            $val = $prop[3] ?? null;
            $val = is_array($val) ? ($val[0] ?? null) : $val;
            if (($prop[0] ?? '') === 'org' && is_string($val) && $val !== '') {
                $org = $val;
            }
            if (($prop[0] ?? '') === 'fn' && is_string($val) && $val !== '') {
                $fn = $val;
            }
        }
        return $org ?? $fn;
    }

    // ------------------------------------------------------------------ WHOIS (port 43)

    private static function viaWhois(string $domain): ?array
    {
        $tld = substr($domain, (int)strrpos($domain, '.') + 1);
        $server = self::whoisServer($tld);
        if ($server === null) {
            return null;
        }
        $query = $server === 'whois.denic.de' ? '-T dn,ace ' . $domain : $domain;
        return self::parseWhois(self::query($server, $query), $domain, $server);
    }

    private static function whoisServer(string $tld): ?string
    {
        $file = self::cacheFile('whois-servers');
        $map = self::readCache($file, 30 * 86400) ?? [];
        if (!isset($map[$tld])) {
            $out = self::query('whois.iana.org', $tld);
            if (!preg_match('/^whois:\s*(\S+)/mi', $out, $m)) {
                return null;
            }
            $map[$tld] = strtolower($m[1]);
            self::writeCache($file, $map);
        }
        return self::publicHost($map[$tld]) ? $map[$tld] : null;
    }

    private static function query(string $server, string $q): string
    {
        $fp = @stream_socket_client('tcp://' . $server . ':43', $errno, $err, 6);
        if (!$fp) {
            throw new \RuntimeException("connect $server: $err");
        }
        stream_set_timeout($fp, 6);
        fwrite($fp, $q . "\r\n");
        $out = '';
        while (!feof($fp) && strlen($out) < 65536) {
            $line = fgets($fp, 4096);
            if ($line === false) {
                break;
            }
            $out .= $line;
        }
        fclose($fp);
        return $out;
    }

    public static function parseWhois(string $text, string $domain, ?string $server = null): array
    {
        // Mail addresses are personal data and not needed here.
        $raw = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[redacted]', $text);
        $raw = mb_substr(trim((string)preg_replace('/[^\P{C}\n\t]+/u', '', (string)$raw)), 0, 6000);

        $first = static function (string $pattern) use ($text): ?string {
            return preg_match('/^[ \t]*(?:' . $pattern . ')[ \t]*:[ \t]*(.+?)[ \t]*$/im', $text, $m) ? trim($m[1]) : null;
        };

        if (preg_match('/^\s*status\s*:\s*(free|available)\b/im', $text)) {
            $registered = false;
        } elseif (preg_match('/^\s*domain(?: name)?\s*:/im', $text)) {
            $registered = true;
        } elseif (preg_match('/no match|not found|no data found|no entries found|nothing found|is free|domain not found/i', $text)) {
            $registered = false;
        } else {
            $registered = null;
        }

        preg_match_all('/^[ \t]*(?:name ?server|nserver)[ \t]*:[ \t]*(\S+)/im', $text, $ns);
        preg_match_all('/^[ \t]*(?:domain )?status[ \t]*:[ \t]*([^\r\n]+)/im', $text, $st);

        $registrant = $first('registrant organi[sz]ation|registrant name|registrant');
        if ($registrant && preg_match('/redact|privacy|withheld|not disclosed|data protected/i', $registrant)) {
            $registrant = null;
        }

        return array_replace(self::blank($domain, 'whois'), [
            'registered' => $registered,
            'registrar' => $first('registrar|sponsoring registrar'),
            'registrant' => $registrant,
            'created' => self::day($first('creat(?:ed|ion date)|registered|registration time|created on')),
            'expires' => self::day($first('registry expiry date|expir(?:y|ation) date|paid-till|renewal date|expires(?: on)?')),
            'updated' => self::day($first('updated date|last[- ]updated|last modified|changed')),
            'status' => array_values(array_unique(array_map(static fn($s) => trim(explode(' ', trim($s))[0]), $st[1] ?? []))),
            'nameservers' => array_values(array_unique(array_map('strtolower', array_map(static fn($n) => rtrim($n, '.'), $ns[1] ?? [])))),
            'server' => $server,
            'raw' => $raw,
        ]);
    }

    // ------------------------------------------------------------------ helpers

    private static function blank(string $domain, string $source): array
    {
        return ['domain' => $domain, 'source' => $source, 'registered' => null, 'registrar' => null, 'registrant' => null,
            'created' => null, 'expires' => null, 'updated' => null, 'status' => [], 'nameservers' => [], 'server' => null, 'raw' => null];
    }

    /** Keep the date part of an ISO or WHOIS date. Unknown formats are passed through. */
    private static function day(?string $d): ?string
    {
        if ($d === null || $d === '') {
            return null;
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $d, $m)) {
            return $m[1];
        }
        $t = strtotime($d);
        return $t ? gmdate('Y-m-d', $t) : $d;
    }

    /** Only talk to public hosts (the whois server name comes from a remote answer, so never trust it blindly). */
    private static function publicHost(string $host): bool
    {
        if (!preg_match('/^[a-z0-9]([a-z0-9.-]{0,251}[a-z0-9])?$/i', $host)) {
            return false;
        }
        $ips = gethostbynamel($host) ?: [];
        if (!$ips) {
            return false;
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }
        return true;
    }

    private static function cacheFile(string $name): string
    {
        $dir = ROOT . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir . '/' . preg_replace('/[^a-z0-9_-]/i', '', $name) . '.json';
    }

    private static function readCache(string $file, int $ttl): ?array
    {
        if (!is_file($file) || filemtime($file) < time() - $ttl) {
            return null;
        }
        $j = json_decode((string)@file_get_contents($file), true);
        return is_array($j) ? $j : null;
    }

    private static function writeCache(string $file, array $data): void
    {
        @file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}
