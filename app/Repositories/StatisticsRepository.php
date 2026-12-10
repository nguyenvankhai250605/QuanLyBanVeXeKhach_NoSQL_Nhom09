<?php

namespace App\Repositories;

use App\Models\LichChay;
use App\Models\VnpayAttempt;
use App\Models\VnpayRefund;

class StatisticsRepository
{
    public function payments($from, $to)
    {
        return VnpayAttempt::with('booking.lichChay.tuyen')->whereNotNull('paid_at')->whereBetween('paid_at', [$from, $to])->get();
    }

    public function refunds($from, $to)
    {
        return VnpayRefund::where('status', 'Succeeded')->whereBetween('completed_at', [$from, $to])->get();
    }

    public function trips($from, $to)
    {
        return LichChay::with(['tuyen', 'xe'])->withCount(['reservations as sold_seats' => fn ($q) => $q->join('ct_dat_ve', 'ct_dat_ve.dat_ve_id', '=', 'dat_ve.id')->whereIn('dat_ve.trang_thai', ['Paid', 'Issued'])])->whereBetween('ngay_khoi_hanh', [$from->toDateString(), $to->toDateString()])->where('trang_thai', '!=', 'Cancelled')->orderBy('ngay_khoi_hanh')->orderBy('gio_khoi_hanh')->get();
    }
}
