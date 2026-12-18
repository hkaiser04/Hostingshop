<?php
declare(strict_types=1);

namespace App\Services\Provisioning;

interface ProviderInterface
{
    /**
     * Create the service on the backend.
     *
     * @param array $service row of `services` (config already decoded in $service['cfg'])
     * @param array $user    row of `users`
     * @param array $specs   decoded product specs
     * @return array{data:array, secret:array} public data (shown in account) and secret data (stored encrypted)
     */
    public function create(array $service, array $user, array $specs): array;

    public function suspend(array $service): void;

    public function unsuspend(array $service): void;

    public function terminate(array $service): void;
}
