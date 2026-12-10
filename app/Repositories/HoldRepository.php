<?php

namespace App\Repositories;

use App\Models\DatVe;

class HoldRepository
{
    public function tripIds()
    {
        return DatVe::where('trang_thai', 'Pending')->whereNotNull('het_han_luc')->where('het_han_luc', '<=', now())->distinct()->pluck('lich_chay_id');
    }

    public function expired(int $trip)
    {
        return DatVe::where('lich_chay_id', $trip)->where('trang_thai', 'Pending')->whereNotNull('het_han_luc')->where('het_han_luc', '<=', now())->orderBy('id')->lockForUpdate()->get();
    }

    public function cancel(DatVe $b): void
    {
        $b->update(['trang_thai' => 'Cancelled', 'ly_do_huy' => 'Hết thời hạn giữ ghế', 'huy_luc' => now()]);
    }
}
