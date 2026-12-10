<?php

namespace App\Repositories\NoSql;

class NetworkRepository
{
    public function __construct(private Gateway $gateway) {}

    public function status(): array { return $this->gateway->request('GET', '/network/status'); }
    public function sync(array $snapshot): array { return $this->gateway->request('PUT', '/network/sync', $snapshot); }
    public function overview(): array { return $this->gateway->request('GET', '/network/overview'); }
    public function paths(string $from, string $to, int $legs): array
    {
        return $this->gateway->request('GET', '/network/paths', ['source' => $from, 'target' => $to, 'max_legs' => $legs]);
    }
}
