<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        foreach ([\App\Models\Tuyen::class, \App\Models\LichChay::class, \App\Models\Xe::class] as $model) {
            $invalidate = function () { \Illuminate\Support\Facades\DB::afterCommit(fn () => app(\App\Services\RedisTripService::class)->invalidate()); };
            $model::saved($invalidate);
            $model::deleted($invalidate);
        }
        \App\Models\DatVe::created(function ($booking) {
            app(\App\Services\ActivityService::class)->record('BOOK_TICKET', $booking->id, $booking->nguoi_dung_id);
        });
        \App\Models\DatVe::updated(function ($booking) {
            if (! $booking->wasChanged('trang_thai')) return;
            $action = match ($booking->trang_thai) {
                'Paid' => 'PAYMENT',
                'Cancelled' => $booking->ly_do_huy === 'Hết thời hạn giữ ghế' ? 'EXPIRE_BOOKING' : 'CANCEL_TICKET',
                default => null,
            };
            if ($action) app(\App\Services\ActivityService::class)->record($action, $booking->id, $booking->nguoi_dung_id, 'Đơn #'.$booking->id);
        });
        \App\Models\Ve::updated(function ($ticket) {
            if ($ticket->wasChanged('da_soat_luc') && $ticket->da_soat_luc) {
                app(\App\Services\ActivityService::class)->record('BOARD_TICKET', $ticket->dat_ve_id, $ticket->nguoi_soat_id, 'Nhân viên xác nhận lên xe');
            }
        });
        \App\Models\VnpayRefund::saved(function ($refund) {
            if ($refund->wasRecentlyCreated || $refund->wasChanged('status')) {
                $owner = $refund->attempt?->booking?->nguoi_dung_id;
                app(\App\Services\ActivityService::class)->record('REFUND_STATUS', $refund->id, auth()->id() ?? $owner, 'Hoàn tiền: '.$refund->status);
            }
        });
        Paginator::defaultView('pagination.vexe');
        Paginator::defaultSimpleView('pagination.simple');
    }
}
