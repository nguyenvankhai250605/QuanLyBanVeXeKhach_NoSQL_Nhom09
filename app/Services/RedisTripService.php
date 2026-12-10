<?php
namespace App\Services;
use App\Models\LichChay;
use App\Repositories\NoSql\Gateway;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
class RedisTripService
{
    public function __construct(private Gateway $gateway) {}
    public function search(array $filters, callable $load): LengthAwarePaginator
    {
        if (! config('nosql.enabled')) return $load();
        $key = hash('sha256', json_encode([$filters, max(1, (int) request('page', 1)), now()->format('Y-m-d'), config('app.timezone')]));
        try {
            // A local random epoch avoids stale cache reuse after an invalidation/network failure.
            $epoch = Cache::get('nosql_search_epoch', 'initial');
            $key = hash('sha256', $key.$epoch);
            $cached = $this->gateway->request('GET', '/cache/'.$key);
            if (! empty($cached['value'])) {
                $data = json_decode($cached['value'], true, 512, JSON_THROW_ON_ERROR);
                $models = LichChay::hydrate($data['items']);
                foreach ($models as $i => $model) {
                    $model->setRelation('tuyen', new \App\Models\Tuyen($data['routes'][$i]));
                    $model->setRelation('xe', new \App\Models\Xe($data['buses'][$i]));
                }
                // A cached future trip can pass its departure time during the TTL.
                if ($models->every(fn ($t) => $t->khoi_hanh_at->isFuture())) {
                    $counts = LichChay::whereIn('id', $models->modelKeys())->withCount([
                        'reservations as occupied_seats' => fn ($q) => $q->join('ct_dat_ve', 'ct_dat_ve.dat_ve_id', '=', 'dat_ve.id')
                            ->where('dat_ve.trang_thai', '!=', 'Cancelled')
                            ->where(fn ($x) => $x->where('dat_ve.trang_thai', '!=', 'Pending')->orWhereNull('dat_ve.het_han_luc')->orWhere('dat_ve.het_han_luc', '>', now()))
                    ])->get()->keyBy('id');
                    foreach ($models as $model) $model->setAttribute('occupied_seats', $counts->get($model->id)?->occupied_seats ?? 0);
                    return new LengthAwarePaginator($models, $data['total'], 12, $data['page'], ['path' => request()->url(), 'query' => request()->query()]);
                }
            }
        } catch (\Throwable $e) { return $load(); }
        $result = $load();
        try {
            $items = $result->getCollection();
            $value = json_encode(['items' => $items->map(fn ($x) => $x->getAttributes())->values()->all(), 'routes' => $items->map(fn ($x) => $x->tuyen->getAttributes())->values()->all(), 'buses' => $items->map(fn ($x) => $x->xe->getAttributes())->values()->all(), 'total' => $result->total(), 'page' => $result->currentPage()], JSON_THROW_ON_ERROR);
            $this->gateway->request('PUT', '/cache/'.$key, ['version' => $cached['version'], 'value' => $value]);
        } catch (\Throwable $e) { Log::notice('Redis cache: bỏ qua ghi cache lỗi.'); }
        return $result;
    }
    public function invalidate(): void
    {
        if (! config('nosql.enabled')) return;
        Cache::forever('nosql_search_epoch', (string) Str::uuid());
        try { $this->gateway->request('POST', '/cache-invalidate'); }
        catch (\Throwable $e) { Log::warning('Redis cache: đã thay epoch cục bộ, chưa đổi version Redis.'); }
    }
    public function remember(int $trip): void
    {
        if (! config('nosql.enabled') || ! auth()->id()) return;
        try { $this->gateway->request('POST', '/recent/'.auth()->id(), ['trip' => $trip]); }
        catch (\Throwable $e) { Log::notice('Redis: chưa cập nhật chuyến vừa xem.'); }
    }
    public function recent(): array
    {
        if (! config('nosql.enabled') || ! auth()->id()) return ['items' => collect(), 'available' => ! config('nosql.enabled')];
        try {
            $ids = $this->gateway->request('GET', '/recent/'.auth()->id())['ids'];
            $map = LichChay::with(['tuyen', 'xe'])->whereIn('id', $ids)->get()->keyBy('id');
            return ['items' => collect($ids)->map(fn ($id) => $map->get($id))->filter(), 'available' => true];
        } catch (\Throwable $e) { return ['items' => collect(), 'available' => false]; }
    }
}
