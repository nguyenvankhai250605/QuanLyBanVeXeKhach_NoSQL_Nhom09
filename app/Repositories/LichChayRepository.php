<?php

namespace App\Repositories;

use App\Models\DatVe;
use App\Models\LichChay;
use App\Models\Tuyen;
use App\Models\Xe;
use Illuminate\Validation\ValidationException;

class LichChayRepository
{
    public function search(array $f, ?int $page = null)
    {
        return LichChay::with(['tuyen', 'xe'])->withCount(['reservations as occupied_seats' => fn ($q) => $q->join('ct_dat_ve', 'ct_dat_ve.dat_ve_id', '=', 'dat_ve.id')->where('dat_ve.trang_thai', '!=', 'Cancelled')->where(fn ($x) => $x->where('dat_ve.trang_thai', '!=', 'Pending')->orWhereNull('dat_ve.het_han_luc')->orWhere('dat_ve.het_han_luc', '>', now()))])->where('trang_thai', 'Open')->whereHas('tuyen', fn ($q) => $q->where('is_active', true))->whereHas('xe', fn ($q) => $q->where('is_active', true))
            ->where(fn ($q) => $q->whereDate('ngay_khoi_hanh', '>', today())->orWhere(fn ($x) => $x->whereDate('ngay_khoi_hanh', today())->where('gio_khoi_hanh', '>', now()->format('H:i:s'))))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereHas('tuyen', fn ($t) => $t->where('diem_di', $v)))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereHas('tuyen', fn ($t) => $t->where('diem_den', $v)))
            ->when($f['bus_type'] ?? null, fn ($q, $v) => $q->whereHas('xe', fn ($x) => $x->where('loai_xe', $v)))
            ->when($f['min_price'] ?? null, fn ($q, $v) => $q->where('gia_ve', '>=', $v))
            ->when($f['max_price'] ?? null, fn ($q, $v) => $q->where('gia_ve', '<=', $v))
            ->when($f['time_from'] ?? null, fn ($q, $v) => $q->where('gio_khoi_hanh', '>=', $v.':00'))
            ->when($f['time_to'] ?? null, fn ($q, $v) => $q->where('gio_khoi_hanh', '<=', $v.':59'))
            ->when($f['date'] ?? null, fn ($q, $v) => $q->whereDate('ngay_khoi_hanh', $v))->orderBy('ngay_khoi_hanh')->orderBy('gio_khoi_hanh')->paginate(12, ['*'], 'page', $page)->withQueryString();
    }

    public function adminSearch(array $f)
    {
        $q = trim($f['q'] ?? '');

        return LichChay::with(['tuyen', 'xe'])
            ->when($q !== '', function ($builder) use ($q) {
                $id = ltrim($q, '#');
                if (ctype_digit($id)) {
                    $builder->where('id', (int) $id);
                } else {
                    $builder->where(fn ($x) => $x->whereHas('tuyen', fn ($t) => $t->where('diem_di', 'like', "%$q%")->orWhere('diem_den', 'like', "%$q%"))->orWhereHas('xe', fn ($t) => $t->where('bien_so', 'like', "%$q%")));
                }
            })
            ->when($f['date_from'] ?? null, fn ($b, $v) => $b->whereDate('ngay_khoi_hanh', '>=', $v))
            ->when($f['date_to'] ?? null, fn ($b, $v) => $b->whereDate('ngay_khoi_hanh', '<=', $v))
            ->when($f['time_from'] ?? null, fn ($b, $v) => $b->where('gio_khoi_hanh', '>=', $v.':00'))
            ->when($f['time_to'] ?? null, fn ($b, $v) => $b->where('gio_khoi_hanh', '<=', $v.':59'))
            ->when($f['route_id'] ?? null, fn ($b, $v) => $b->where('tuyen_id', $v))
            ->when($f['bus_id'] ?? null, fn ($b, $v) => $b->where('xe_id', $v))
            ->when($f['status'] ?? null, fn ($b, $v) => $b->where('trang_thai', $v))
            ->orderBy('ngay_khoi_hanh')->orderBy('gio_khoi_hanh')->orderBy('id')->paginate(10)->appends($f);
    }

    public function filterOptions(): array
    {
        // Include inactive routes and buses for historical lookup.
        return ['routes' => Tuyen::orderBy('diem_di')->orderBy('diem_den')->get(), 'buses' => Xe::orderBy('bien_so')->get()];
    }

    public function find(int $id): LichChay
    {
        return LichChay::with(['tuyen', 'xe'])->findOrFail($id);
    }

    public function lock(int $id): LichChay
    {
        return LichChay::with(['tuyen', 'xe'])->lockForUpdate()->findOrFail($id);
    }

    public function used(int $id): bool
    {
        return DatVe::where('lich_chay_id', $id)->exists();
    }

    public function activeBookings(int $id): bool
    {
        return DatVe::where('lich_chay_id', $id)->where('trang_thai', '!=', 'Cancelled')->exists();
    }

    public function overlapping(int $bus, $start, $end, ?int $id): bool
    {
        $buffer = max(0, (int) config('booking.turnaround_minutes'));
        $others = LichChay::with('tuyen')->where('xe_id', $bus)->where('trang_thai', '!=', 'Cancelled')->when($id, fn ($q) => $q->where('id', '!=', $id))->get();
        foreach ($others as $other) {
            $a = $other->khoi_hanh_at;
            $b = $other->ket_thuc_at;
            if (! $b) {
                $minutes = (int) $other->tuyen->thoi_gian_du_kien_ph;
                if ($minutes <= 0) {
                    throw ValidationException::withMessages(['lich_chay' => 'Lịch #'.$other->id.' của xe chưa có thời gian kết thúc. Cần cập nhật trước khi xếp thêm chuyến.']);
                }$b = $a->copy()->addMinutes($minutes);
            }
            if ($start->lt($b->copy()->addMinutes($buffer)) && $end->copy()->addMinutes($buffer)->gt($a)) {
                return true;
            }
        }

        return false;
    }

    public function duplicate(array $d, ?int $id): bool
    {
        return LichChay::where('xe_id', $d['xe_id'])->whereDate('ngay_khoi_hanh', $d['ngay_khoi_hanh'])->where('gio_khoi_hanh', $d['gio_khoi_hanh'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
    }

    public function save(array $d, ?int $id): LichChay
    {
        if ($id) {
            $t = $this->find($id);
            $t->update($d);

            return $t;
        }

        return LichChay::create($d);
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
    }
}
