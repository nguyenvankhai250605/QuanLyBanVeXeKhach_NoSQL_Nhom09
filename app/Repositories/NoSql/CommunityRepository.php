<?php
namespace App\Repositories\NoSql;
class CommunityRepository
{
    public function __construct(private Gateway $gateway) {}
    public function list(string $kind, array $filters): array { return $this->gateway->request('GET', '/content/'.$kind, array_filter($filters, fn ($v) => $v !== null && $v !== '')); }
    public function create(string $kind, array $data): array { return $this->gateway->request('POST', '/content/'.$kind, $data); }
    public function update(string $kind, string $id, array $data): array { return $this->gateway->request('PUT', '/content/'.$kind.'/'.$id, $data); }
    public function delete(string $kind, string $id, array $actor): array { return $this->gateway->request('DELETE', '/content/'.$kind.'/'.$id, $actor); }
    public function stats(?int $trip = null, string $group = 'lichChayId'): array { return $this->gateway->request('GET', '/stats/reviews', array_filter(['trip' => $trip, 'group' => $group])); }
    public function purgeNews(int $id): void { $this->gateway->request('DELETE', '/news/'.$id.'/comments'); }
}
