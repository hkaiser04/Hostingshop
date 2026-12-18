<?php
declare(strict_types=1);

namespace App\Core;

/** Small cURL wrapper. Reuses one handle (and cookies, if enabled) for several calls. */
final class Http
{
    private \CurlHandle $ch;

    public function __construct(private bool $verifyTls = true, private int $timeout = 25, bool $cookies = false)
    {
        $this->ch = curl_init();
        if ($cookies) {
            curl_setopt($this->ch, CURLOPT_COOKIEFILE, '');
        }
    }

    /**
     * @param array|string|null $body array => form-encoded, string => sent as-is
     * @return array{status:int, body:string, json:mixed}
     */
    public function request(string $method, string $url, array|string|null $body = null, array $headers = []): array
    {
        curl_reset($this->ch); // keeps cookies and connections
        $opts = [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => $this->verifyTls,
            CURLOPT_SSL_VERIFYHOST => $this->verifyTls ? 2 : 0,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = is_array($body) ? http_build_query($body) : $body;
        }
        curl_setopt_array($this->ch, $opts);
        $res = curl_exec($this->ch);
        if ($res === false) {
            throw new \RuntimeException('HTTP error: ' . curl_error($this->ch));
        }
        $text = (string)$res;
        return [
            'status' => (int)curl_getinfo($this->ch, CURLINFO_RESPONSE_CODE),
            'body' => $text,
            'json' => json_decode($text, true),
        ];
    }

    public function __destruct()
    {
        curl_close($this->ch);
    }
}
