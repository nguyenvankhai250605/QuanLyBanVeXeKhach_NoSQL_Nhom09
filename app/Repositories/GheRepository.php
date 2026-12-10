<?php

namespace App\Repositories;

use App\Models\Ghe;
use Illuminate\Support\Facades\DB;

class GheRepository
{
    public function ofBus(int $id)
    {
        return Ghe::where('xe_id', $id)->orderBy('tang')->orderBy('so_ghe')->get();
    }

    public function chosen(int $xeId, array $ids)
    {
        return Ghe::where('xe_id', $xeId)->whereIn('id', $ids)->get();
    }

    public function booked(int $tripId): array
    {
        return DB::table('giu_ghe')->join('dat_ve', 'dat_ve.id', '=', 'giu_ghe.dat_ve_id')->where('giu_ghe.lich_chay_id', $tripId)->where('dat_ve.trang_thai', '!=', 'Cancelled')->where(fn ($q) => $q->where('dat_ve.trang_thai', '!=', 'Pending')->orWhereNull('dat_ve.het_han_luc')->orWhere('dat_ve.het_han_luc', '>', now()))->pluck('giu_ghe.ghe_id')->all();
    }

    public function reserve(int $tripId, int $bookingId, array $ids): void
    {
        DB::table('giu_ghe')->insert(array_map(fn ($id) => ['lich_chay_id' => $tripId, 'dat_ve_id' => $bookingId, 'ghe_id' => $id], $ids));
    }

    public function heldForBooking(int $bookingId): int
    {
        return DB::table('giu_ghe')->where('dat_ve_id', $bookingId)->count();
    }

    public function release(int $bookingId): void
    {
        DB::table('giu_ghe')->where('dat_ve_id', $bookingId)->delete();
    }
}
