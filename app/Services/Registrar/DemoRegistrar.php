<?php
declare(strict_types=1);

namespace App\Services\Registrar;

/** Availability via DNS (NS/SOA lookup), registration and transfers are only simulated. Use for development. */
final class DemoRegistrar implements RegistrarInterface
{
    public function isAvailable(string $domain): ?bool
    {
        // Test names that work without DNS: taken-*, fail-* and slow-* count as registered (see transfer()).
        if (preg_match('/^(taken|fail|slow)-/', $domain)) {
            return false;
        }
        if (!function_exists('checkdnsrr')) {
            return null;
        }
        $d = rtrim($domain, '.') . '.';
        if (checkdnsrr($d, 'NS') || checkdnsrr($d, 'SOA') || checkdnsrr($d, 'A')) {
            return false;
        }
        // No DNS records does not prove availability, but it is a good indicator for a demo.
        return true;
    }

    public function register(string $domain, int $years, array $user): array
    {
        return ['registrar' => 'demo', 'note' => 'Simulated registration, nothing was ordered at a registry.'];
    }

    public function renew(string $domain, int $years): void
    {
    }

    /**
     * Simulated. For testing: domains starting with "fail-" are rejected, "slow-" stay pending,
     * everything else is completed on the next status check.
     */
    public function transfer(string $domain, string $authCode, array $user): array
    {
        return ['registrar' => 'demo', 'note' => 'Simulated transfer, nothing was ordered at a registry.'];
    }

    public function transferStatus(string $domain): string
    {
        return match (true) {
            str_starts_with($domain, 'fail-') => 'failed',
            str_starts_with($domain, 'slow-') => 'pending',
            default => 'completed',
        };
    }
}
