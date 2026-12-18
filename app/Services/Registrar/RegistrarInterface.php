<?php
declare(strict_types=1);

namespace App\Services\Registrar;

interface RegistrarInterface
{
    /** true = free, false = taken, null = could not be determined */
    public function isAvailable(string $domain): ?bool;

    /** @return array registrar data to store (e.g. order id) */
    public function register(string $domain, int $years, array $user): array;

    public function renew(string $domain, int $years): void;

    /**
     * Start an inbound transfer with the EPP/auth code. Transfers finish asynchronously, usually within 5-7 days.
     * @return array registrar data to store (e.g. order id)
     */
    public function transfer(string $domain, string $authCode, array $user): array;

    /** 'pending' = still running, 'completed' = domain is with us now, 'failed' = rejected, cancelled or wrong code */
    public function transferStatus(string $domain): string;
}
