<?php

namespace App\Support;

use App\Models\DatVe;

/** Presentation labels derived from persisted state; never changes the booking. */
class TicketStatus
{
    public static function describe(DatVe $booking): array
    {
        $cancelled = $booking->trang_thai === 'Cancelled';
        $paid = in_array($booking->trang_thai, ['Paid', 'Issued'], true);
        $issued = $paid && $booking->ve !== null && ! $cancelled;
        $pending = $booking->trang_thai === 'Pending';
        $future = $booking->lichChay->khoi_hanh_at->isFuture();
        $tripCancelled = $booking->lichChay->trang_thai === 'Cancelled';
        $refunds = $booking->vnpayAttempts->map(fn ($a) => $a->refund)->filter();
        $hasRefund = $refunds->contains('status', 'Succeeded');
        $refundPending = $refunds->contains(fn ($r) => in_array($r->status, ['Sending', 'Processing', 'Unknown'], true));
        $key = $cancelled ? 'cancelled' : ($issued ? 'issued' : ($paid ? 'paid' : ($pending ? 'pending' : 'unknown')));

        return [
            'key' => $key,
            'label' => ['pending' => 'Chờ thanh toán', 'paid' => 'Đã thanh toán', 'issued' => 'Đã phát hành vé', 'cancelled' => 'Đã hủy', 'unknown' => 'Cần kiểm tra trạng thái'][$key],
            'paid' => $paid,
            'issued' => $issued,
            'cancelled' => $cancelled,
            'canPay' => $pending && $future && ! $tripCancelled && (!$booking->het_han_luc || $booking->het_han_luc->isFuture()),
            'canCancel' => ! $cancelled && $future && !$booking->ve?->da_soat_luc,
            'paymentLabel' => $hasRefund && $cancelled ? 'Đã hoàn tiền qua VNPay' : ($refundPending && $cancelled ? 'Đang xử lý hoàn tiền' : ($booking->thanhToan?->trang_thai === 'RefundPending' ? 'Chờ xử lý hoàn tiền' : ($booking->thanhToan?->trang_thai === 'Refunded' ? 'Đã ghi nhận hủy thanh toán' : ($booking->thanhToan?->trang_thai === 'Success' || $paid ? 'Đã thanh toán' : 'Chưa thanh toán')))),
            'tripLabel' => $tripCancelled ? 'Chuyến đã hủy' : ($future ? 'Sắp khởi hành' : 'Đã khởi hành'),
        ];
    }
}
