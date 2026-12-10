<?php

namespace App\Repositories;

use App\Models\DatVe;
use App\Models\DiemDonTra;
use App\Models\Ghe;
use App\Models\LichChay;
use App\Models\LienHe;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\Ve;
use App\Models\Xe;

class OperationsRepository
{
    public function buses(string $q)
    {
        return Xe::when($q, fn ($b) => $b->where('bien_so', 'like', '%'.$q.'%'))->orderBy('bien_so')->paginate(12)->withQueryString();
    }

    public function bus(?int $id, bool $lock = false)
    {
        return $id ? Xe::when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id) : null;
    }

    public function saveBus(array $data, ?Xe $bus): Xe
    {
        if ($bus) {
            $bus->update($data);

            return $bus;
        }

        return Xe::create($data);
    }

    public function busUsed(int $id): bool
    {
        return LichChay::where('xe_id', $id)->exists();
    }

    public function seats(Xe $bus, array $rows): void
    {
        Ghe::where('xe_id', $bus->id)->delete();
        $bus->ghes()->createMany($rows);
    }

    public function points(?int $route = null)
    {
        return DiemDonTra::with('tuyen')->when($route, fn ($q) => $q->where('tuyen_id', $route))->orderBy('tuyen_id')->orderBy('thu_tu')->paginate(20)->withQueryString();
    }

    public function routes()
    {
        return Tuyen::orderBy('diem_di')->get();
    }

    public function point(int $id, bool $lock = false)
    {
        return DiemDonTra::when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }

    public function routePoints(int $route)
    {
        return DiemDonTra::where('tuyen_id', $route)->where('is_active', true)->orderBy('thu_tu')->get();
    }

    public function savePoint(array $d, ?int $id)
    {
        if ($id) {
            $r = $this->point($id, true);
            $r->update($d);

            return $r;
        }

        return DiemDonTra::create($d);
    }

    public function contacts(string $status)
    {
        return LienHe::when($status, fn ($q) => $q->where('trang_thai_xu_ly', $status))->latest()->paginate(15)->withQueryString();
    }

    public function saveContact(int $id, array $d): void
    {
        LienHe::findOrFail($id)->update($d);
    }

    public function manifest(int $trip)
    {
        return DatVe::with(['nguoiDung', 'chiTiets.ghe', 've.checkedBy'])->where('lich_chay_id', $trip)->whereIn('trang_thai', ['Paid', 'Issued'])->orderBy('id')->get();
    }

    public function isStaff(int $id): bool
    {
        return NguoiDung::whereKey($id)->where('role', 'Staff')->where('is_active', true)->exists();
    }

    public function ticket(string $code)
    {
        return Ve::where('ma_ve', $code)->firstOrFail();
    }

    public function lockTicket(string $code)
    {
        return Ve::where('ma_ve', $code)->lockForUpdate()->firstOrFail();
    }

    public function checkTicket(Ve $ticket, int $actor): void
    {
        $ticket->update(['da_soat_luc' => now(), 'nguoi_soat_id' => $actor]);
    }
}
