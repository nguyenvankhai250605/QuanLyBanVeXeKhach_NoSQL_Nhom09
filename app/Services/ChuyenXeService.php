<?php

namespace App\Services;

use App\Models\DiemDonTra;
use App\Models\Xe;
use App\Repositories\GheRepository;
use App\Repositories\LichChayRepository;
use App\Repositories\NewsRepository;
use App\Repositories\OperationsRepository;
use App\Repositories\TuyenRepository;
use App\Repositories\XeRepository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ChuyenXeService
{
    public function __construct(private TuyenRepository $tuyens, private XeRepository $xes, private LichChayRepository $trips, private GheRepository $seats, private NewsRepository $news) {}

    public function home(array $filters): array
    {
        $routes = $this->tuyens->active();
        $destinationMap = $routes->groupBy('diem_di')->map(
            fn ($items) => $items->pluck('diem_den')->unique()->sort()->values()->all()
        )->all();
        $from = $filters['from'] ?? '';
        $to = $filters['to'] ?? '';
        $validFrom = $from === '' || array_key_exists($from, $destinationMap);
        $validPair = $to === '' || ($from !== '' && in_array($to, $destinationMap[$from] ?? [], true));
        $warning = ! $validFrom || ! $validPair
            ? 'Điểm đi hoặc tuyến đã chọn không còn trong danh sách hoạt động. Vui lòng chọn lại.'
            : null;

        $trips = app(RedisTripService::class)->search($filters, fn () => $this->trips->search($filters));
        $alternativeDate = null;
        if ($trips->isEmpty() && !empty($filters['date']) && $validFrom && $validPair) {
            $otherFilters = $filters;
            unset($otherFilters['date']);
            $alternativeDate = $this->trips->search($otherFilters, 1)->first()?->ngay_khoi_hanh?->toDateString();
        }

        return [
            'alternativeDate' => $alternativeDate,
            'busTypes' => Xe::where('is_active', true)->distinct()->orderBy('loai_xe')->pluck('loai_xe'),
            'trips' => $trips,
            'news' => $this->news->latest(),
            'diemDiList' => array_keys($destinationMap),
            'destinationMap' => $destinationMap,
            'selectedFrom' => $validFrom ? $from : '',
            'selectedTo' => $validPair ? $to : '',
            'destinationOptions' => $validFrom ? ($destinationMap[$from] ?? []) : [],
            'filterWarning' => $warning,
        ];
    }

    public function detail(int $id): array
    {
        $trip = $this->trips->find($id);

        return ['points' => app(OperationsRepository::class)->routePoints($trip->tuyen_id), 'trip' => $trip, 'seats' => $this->seats->ofBus($trip->xe_id), 'bookedSeats' => $this->seats->booked($id), 'canBook' => $trip->trang_thai === 'Open' && $trip->khoi_hanh_at->isFuture() && $trip->tuyen->is_active && $trip->xe->is_active];
    }

    public function canBook(int $id): bool
    {
        $t = $this->trips->find($id);

        return $t->trang_thai === 'Open' && $t->khoi_hanh_at->isFuture() && $t->tuyen->is_active && $t->xe->is_active;
    }

    public function bookedSeats(int $id): array
    {
        $this->trips->find($id);

        return $this->seats->booked($id);
    }

    public function routes(string $q): array
    {
        return ['items' => $this->tuyens->search($q)];
    }

    public function routeForm(?int $id): array
    {
        return ['item' => $id ? $this->tuyens->find($id) : null];
    }

    public function saveRoute(array $data, ?int $id = null): string
    {
        $data['diem_di'] = preg_replace('/\s+/u', ' ', trim($data['diem_di']));
        $data['diem_den'] = preg_replace('/\s+/u', ' ', trim($data['diem_den']));
        if (mb_strtolower($data['diem_di']) === mb_strtolower($data['diem_den'])) {
            $this->fail('Điểm đi và điểm đến phải khác nhau.');
        }
        $createReverse = $id === null && (bool) ($data['create_reverse'] ?? false);
        unset($data['create_reverse']);
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        try {
            return DB::transaction(function () use ($data, $id, $createReverse) {
                if ($this->tuyens->duplicate($data, $id)) {
                    $this->fail('Tuyến này đã tồn tại.');
                }
                $this->tuyens->save($data, $id);
                if ($id !== null) {
                    return 'Đã cập nhật tuyến. Tuyến chiều ngược lại được quản lý độc lập.';
                }
                if (! $createReverse) {
                    return 'Đã thêm tuyến. Chưa tạo lịch chạy; bạn có thể thêm lịch trong mục Lịch chạy.';
                }
                $reverse = $this->tuyens->ensureReverse($data);
                $direction = $data['diem_den'].' → '.$data['diem_di'];
                if ($reverse->wasRecentlyCreated) {
                    return 'Đã thêm tuyến và tuyến chiều ngược lại '.$direction.'. Bạn cần tạo lịch chạy riêng cho mỗi chiều.';
                }

                return 'Đã thêm tuyến. Tuyến chiều ngược lại '.$direction.' đã tồn tại'
                    .($reverse->is_active ? '' : ' và đang ngừng hoạt động')
                    .', hệ thống giữ nguyên và không tạo trùng.';
            });
        } catch (UniqueConstraintViolationException $exception) {
            $this->fail('Tuyến này đã được tạo. Vui lòng kiểm tra lại danh sách tuyến.');
        }
    }

    public function deleteRoute(int $id): void
    {
        if ($this->tuyens->used($id) || DiemDonTra::where('tuyen_id', $id)->exists()) {
            $this->fail('Tuyến đã có lịch chạy. Bạn có thể sửa và ngừng hoạt động thay vì xóa.');
        }$this->tuyens->delete($id);
    }

    public function trips(array $filters): array
    {
        return ['items' => $this->trips->adminSearch($filters), 'filters' => $filters, ...$this->trips->filterOptions()];
    }

    public function tripForm(?int $id): array
    {
        return ['item' => $id ? $this->trips->find($id) : null, 'tuyens' => $this->tuyens->active(), 'xes' => $this->xes->active()];
    }

    public function saveTrip(array $d, ?int $id = null): void
    {
        DB::transaction(function () use ($d, $id) {
            $this->xes->lock((int) $d['xe_id']);
            if ($id) {
                $this->trips->lock($id);
                if ($this->trips->activeBookings($id)) {
                    $this->fail('Chuyến đã có đơn đặt vé còn hiệu lực nên không thể thay đổi.');
                }
            }
            if (! $this->tuyens->find((int) $d['tuyen_id'])->is_active || ! $this->xes->find((int) $d['xe_id'])->is_active) {
                $this->fail('Tuyến hoặc xe đang ngừng hoạt động.');
            }
            if (Carbon::parse($d['ngay_khoi_hanh'].' '.$d['gio_khoi_hanh'])->isPast()) {
                $this->fail('Thời gian khởi hành phải ở tương lai.');
            }
            $start = Carbon::parse($d['ngay_khoi_hanh'].' '.$d['gio_khoi_hanh']);
            $minutes = (int) $this->tuyens->find((int) $d['tuyen_id'])->thoi_gian_du_kien_ph;
            if (! empty($d['ket_thuc_at'])) {
                $end = Carbon::parse($d['ket_thuc_at']);
            } elseif ($minutes > 0) {
                $end = $start->copy()->addMinutes($minutes);
            } else {
                $this->fail('Vui lòng nhập giờ đến dự kiến hoặc cập nhật thời gian hành trình của tuyến.');
            }
            if ($end->lte($start) || $end->gt($start->copy()->addDays(7))) {
                $this->fail('Giờ đến phải sau giờ đi và hành trình không quá 7 ngày.');
            }
            $d['ket_thuc_at'] = $end;
            if ($d['trang_thai'] !== 'Cancelled' && $this->trips->overlapping((int) $d['xe_id'], $start, $end, $id)) {
                $this->fail('Xe bị chồng lịch hoặc chưa đủ thời gian chuẩn bị giữa hai chuyến.');
            }
            if ($this->trips->duplicate($d, $id)) {
                $this->fail('Xe đã có lịch chạy trùng thời điểm.');
            }$this->trips->save($d, $id);
        });
    }

    public function deleteTrip(int $id): void
    {
        DB::transaction(function () use ($id) {
            $this->trips->lock($id);
            if ($this->trips->used($id)) {
                $this->fail('Chuyến đã có lịch sử đặt vé nên không thể xóa.');
            }$this->trips->delete($id);
        });
    }

    private function fail(string $m): never
    {
        throw ValidationException::withMessages(['nghiep_vu' => $m]);
    }
}
