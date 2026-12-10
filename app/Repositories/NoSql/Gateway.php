<?php
namespace App\Repositories\NoSql;

use Illuminate\Support\Facades\Http;

class Gateway
{
    public function request(string $method, string $path, array $data = []): array
    {
        if (! config('nosql.enabled') || ! config('nosql.token')) {
            throw new \RuntimeException('NoSQL chưa được cấu hình.');
        }
        $http = Http::baseUrl(rtrim(config('nosql.url'), '/'))
            ->withHeaders(['X-NoSQL-Token' => config('nosql.token')])->acceptJson()
            ->connectTimeout(2)->timeout(config('nosql.timeout'));
        $response = $http->send($method, $path, $method === 'GET' ? ['query' => $data] : ['json' => $data]);
        $response->throw();
        return $response->json();
    }
}
