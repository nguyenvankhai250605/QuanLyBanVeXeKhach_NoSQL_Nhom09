<?php

namespace App\Services;

use App\Models\Tuyen;
use App\Repositories\NoSql\NetworkRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class GraphNetworkService
{
    public function __construct(private NetworkRepository $network) {}

    public static function placeKey(string $name): string
    {
        return hash('sha256', mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)), 'UTF-8'));
    }

    private function snapshot(): array
    {
        $routes = Tuyen::where('is_active', true)->orderBy('id')->get()->map(fn ($r) => [
            'id' => $r->id, 'from' => $r->diem_di, 'to' => $r->diem_den,
            'from_key' => self::placeKey($r->diem_di), 'to_key' => self::placeKey($r->diem_den),
            'distance_km' => $r->khoang_cach_km === null ? null : (float) $r->khoang_cach_km,
            'duration_minutes' => $r->thoi_gian_du_kien_ph === null ? null : (int) $r->thoi_gian_du_kien_ph,
        ])->all();
        return ['routes' => $routes, 'version' => hash('sha256', json_encode($routes, JSON_THROW_ON_ERROR))];
    }

    public function sync(): array
    {
        $snapshot = $this->snapshot();
        return $this->network->sync($snapshot);
    }

    private function ensureCurrent(): string
    {
        $snapshot = $this->snapshot();
        $state = $this->network->status();
        if (($state['version'] ?? null) !== $snapshot['version']) {
            $this->network->sync($snapshot);
        }
        return $snapshot['version'];
    }

    public function options(): array
    {
        return Tuyen::where('is_active', true)->get(['diem_di', 'diem_den'])
            ->flatMap(fn ($r) => [$r->diem_di, $r->diem_den])
            ->unique(fn ($name) => self::placeKey($name))->sort()->values()->all();
    }

    public function suggestions(array $filters): array
    {
        $options = $this->options();
        $result = ['places' => $options, 'items' => [], 'available' => true, 'searched' => false];
        if (empty($filters['from']) || empty($filters['to'])) return $result;
        $result['searched'] = true;
        $from = self::placeKey($filters['from']);
        $to = self::placeKey($filters['to']);
        $valid = array_map(fn ($name) => self::placeKey($name), $options);
        if ($from === $to || ! in_array($from, $valid, true) || ! in_array($to, $valid, true)) {
            throw ValidationException::withMessages(['journey' => 'Chọn hai địa điểm khác nhau trong mạng lưới hoạt động.']);
        }
        try {
            $version = $this->ensureCurrent();
            $paths = $this->network->paths($from, $to, ($filters['transfers'] ?? 1) + 1);
            if (($paths['version'] ?? null) !== $version) throw new \RuntimeException('Graph snapshot changed');
            $ids = collect($paths['items'] ?? [])->flatMap(fn ($p) => $p['routeIds'] ?? [])->unique();
            $routes = Tuyen::where('is_active', true)->whereIn('id', $ids)->get()->keyBy('id');
            $seen = [];
            foreach ($paths['items'] ?? [] as $path) {
                $legIds = array_map('intval', $path['routeIds'] ?? []);
                if (! count($legIds) || count($legIds) > (($filters['transfers'] ?? 1) + 1)) continue;
                $legs = collect($legIds)->map(fn ($id) => $routes->get($id));
                if ($legs->contains(null)) continue;
                // Revalidate every edge with SQL after graph traversal; never offer stale routes.
                $cursor = $from;
                $visited = [$cursor];
                foreach ($legs as $leg) {
                    if (self::placeKey($leg->diem_di) !== $cursor) continue 2;
                    $cursor = self::placeKey($leg->diem_den);
                    if (in_array($cursor, $visited, true)) continue 2;
                    $visited[] = $cursor;
                }
                if ($cursor !== $to) continue;
                $key = implode(':', $legIds);
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $result['items'][] = ['legs' => $legs, 'transfers' => $legs->count() - 1,
                    'distance' => $legs->every(fn ($r) => $r->khoang_cach_km > 0) ? $legs->sum('khoang_cach_km') : null];
            }
            app(ActivityService::class)->record('SEARCH_NETWORK');
        } catch (\Throwable $e) {
            Log::notice('ArangoDB: chưa tra cứu được mạng lưới', ['error_type' => get_class($e)]);
            $result['available'] = false;
        }
        return $result;
    }

    public function admin(): array
    {
        try {
            $version = $this->ensureCurrent();
            $graph = $this->network->overview();
            if (($graph['version'] ?? null) !== $version) throw new \RuntimeException('Graph snapshot changed');
            return ['graph' => $graph, 'stats' => $this->network->status(), 'available' => true];
        } catch (\Throwable $e) {
            return ['graph' => ['places' => [], 'connections' => []], 'stats' => [], 'available' => false];
        }
    }
}
