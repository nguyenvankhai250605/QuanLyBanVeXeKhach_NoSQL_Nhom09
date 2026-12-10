<?php

namespace App\Repositories;

use App\Models\DatVe;
use App\Models\ThanhToan;
use App\Models\Ve;

class DatVeRepository
{
    public function find(int $id): DatVe
    {
        return DatVe::with(['lichChay.tuyen', 'lichChay.xe', 'chiTiets.ghe', 've', 'thanhToan', 'vnpayAttempts.refund'])->findOrFail($id);
    }

    public function lock(int $id): DatVe
    {
        return DatVe::with(['lichChay', 've', 'thanhToan', 'vnpayAttempts.refund'])->lockForUpdate()->findOrFail($id);
    }

    public function forUser(int $id, string $status = 'all')
    {
        $query = DatVe::with(['lichChay.tuyen', 'lichChay.xe', 'chiTiets.ghe', 've', 'thanhToan', 'vnpayAttempts.refund'])
            ->where('nguoi_dung_id', $id);
        $this->applyTicketStatus($query, $status);

        return $query->orderByDesc('id')->paginate(6)->withQueryString();
    }

    public function ticketCounts(int $id): array
    {
        $base = DatVe::where('nguoi_dung_id', $id);
        $counts = ['all' => (clone $base)->count()];
        foreach (['pending', 'paid', 'issued', 'cancelled'] as $status) {
            $query = clone $base;
            $this->applyTicketStatus($query, $status);
            $counts[$status] = $query->count();
        }

        return $counts;
    }

    private function applyTicketStatus($query, string $status): void
    {
        match ($status) {
            'pending' => $query->where('trang_thai', 'Pending'),
            'paid' => $query->whereIn('trang_thai', ['Paid', 'Issued'])->whereDoesntHave('ve'),
            'issued' => $query->whereIn('trang_thai', ['Paid', 'Issued'])->whereHas('ve'),
            'cancelled' => $query->where('trang_thai', 'Cancelled'),
            default => null,
        };
    }

    public function create(array $data, array $gheIds): DatVe
    {
        $b = DatVe::create($data);
        $b->chiTiets()->createMany(array_map(fn ($id) => ['ghe_id' => $id, 'don_gia' => $data['tong_tien'] / count($gheIds)], $gheIds));

        return $b;
    }

    public function status(DatVe $b, string $s): void
    {
        $b->update(['trang_thai' => $s]);
    }

    public function pay(DatVe $b, array $d): void
    {
        ThanhToan::create(['dat_ve_id' => $b->id, 'so_tien' => $b->tong_tien, 'provider' => $d['provider'], 'provider_ref' => $d['provider_ref'] ?? null, 'trang_thai' => 'Success']);
    }

    public function issue(DatVe $b, string $code): void
    {
        Ve::create(['dat_ve_id' => $b->id, 'ma_ve' => $code]);
    }

    public function refund(DatVe $b): void
    {
        if ($b->thanhToan) {
            $b->thanhToan->update(['trang_thai' => $b->thanhToan->provider === 'VNPAY Sandbox' ? 'RefundPending' : 'Refunded']);
        }
    }
}
