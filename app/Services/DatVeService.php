<?php

namespace App\Services;

use App\Models\DatVe;
use App\Models\NguoiDung;
use App\Repositories\DatVeRepository;
use App\Repositories\GheRepository;
use App\Repositories\LichChayRepository;
use App\Repositories\NguoiDungRepository;
use App\Repositories\VnpayRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DatVeService
{
    public function __construct(private DatVeRepository $bookings, private LichChayRepository $trips, private GheRepository $seats, private NguoiDungRepository $users) {}

    public function book(NguoiDung $user, array $d): DatVe
    {
        app(HoldService::class)->releaseTrip((int) $d['lich_chay_id']);

        return DB::transaction(function () use ($user, $d) {
            // Khóa chuyến trước khi đọc ghế, tất cả luồng đặt/thu tiền/hủy dùng cùng thứ tự khóa.
            $trip = $this->trips->lock((int) $d['lich_chay_id']);
            if (! $this->users->find($user->id)->is_active) {
                $this->fail('Tài khoản đã bị khóa.');
            }
            if ($trip->trang_thai !== 'Open' || ! $trip->khoi_hanh_at->isFuture() || ! $trip->tuyen->is_active || ! $trip->xe->is_active) {
                $this->fail('Chuyến xe đã khởi hành hoặc không còn mở bán.');
            }
            $ids = array_values(array_unique(array_map('intval', $d['ghe_ids'])));
            sort($ids);
            if (! $ids || count($ids) > 10) {
                $this->fail('Vui lòng chọn từ 1 đến 10 ghế.');
            }
            if ($this->seats->chosen($trip->xe_id, $ids)->count() !== count($ids)) {
                $this->fail('Có ghế không thuộc xe của chuyến này.');
            }
            if (array_intersect($ids, $this->seats->booked($trip->id))) {
                $this->fail('Ghế vừa được người khác đặt. Vui lòng chọn lại.');
            }
            // Giá tính hoàn toàn từ CSDL, không dùng tổng tiền do trình duyệt gửi lên.
            $b = $this->bookings->create(['nguoi_dung_id' => $user->id, 'lich_chay_id' => $trip->id, 'tong_tien' => (int) $trip->gia_ve * count($ids), 'trang_thai' => 'Pending', 'het_han_luc' => now()->addMinutes(max(1, min(60, config('booking.hold_minutes'))))->min($trip->khoi_hanh_at)], $ids);
            $this->seats->reserve($trip->id, $b->id, $ids);
            app(BookingDetailsService::class)->apply($b, $d, $ids);

            return $b;
        }, 3);
    }

    public function owned(int $id, int $userId): DatVe
    {
        $b = $this->bookings->find($id);
        abort_unless($b->nguoi_dung_id === $userId, 403, 'Bạn không có quyền xem đơn này.');

        return $b;
    }

    public function list(int $userId, string $status = 'all')
    {
        return $this->bookings->forUser($userId, $status);
    }

    public function ticketCounts(int $userId): array
    {
        return $this->bookings->ticketCounts($userId);
    }

    public function pay(int $id, int $userId, array $d): DatVe
    {
        if (! config('vnpay.allow_simulation') || ($d['provider'] ?? '') === 'VNPAY') {
            $this->fail('Thanh toán VNPAY cần được xác minh qua cổng thanh toán. Phương thức thanh toán nội bộ hiện không khả dụng.');
        }
        $original = $this->owned($id, $userId);
        app(HoldService::class)->releaseTrip($original->lich_chay_id);

        return DB::transaction(function () use ($original, $id, $userId, $d) {
            $trip = $this->trips->lock($original->lich_chay_id);
            $b = $this->bookings->lock($id);
            abort_unless($b->nguoi_dung_id === $userId, 403);
            if ($b->trang_thai === 'Paid') {
                return $this->bookings->find($id);
            }
            if ($b->trang_thai !== 'Pending' || ($b->het_han_luc && $b->het_han_luc->lte(now()))) {
                $this->fail('Đơn đã hủy, không thể thanh toán.');
            }
            if (! $trip->khoi_hanh_at->isFuture() || $trip->trang_thai === 'Cancelled') {
                $this->fail('Chuyến đã khởi hành hoặc bị hủy.');
            }
            if ((int) $b->tong_tien <= 0) {
                $this->fail('Tổng tiền không hợp lệ.');
            }
            if (app(VnpayRepository::class)->pending($id) || app(VnpayRepository::class)->hasReview($id)) {
                $this->fail('Đơn có thanh toán VNPAY đang chờ hoặc cần đối soát.');
            }
            $this->bookings->pay($b, $d);
            $this->bookings->status($b, 'Paid');
            $this->bookings->issue($b, 'VE'.now()->format('ymd').Str::upper(Str::random(12)));

            return $this->bookings->find($id);
        }, 3);
    }

    public function cancel(int $id, int $userId): void
    {
        $original = $this->owned($id, $userId);
        DB::transaction(function () use ($original, $id) {
            $trip = $this->trips->lock($original->lich_chay_id);
            $b = $this->bookings->lock($id);
            if ($b->trang_thai === 'Cancelled') {
                $this->fail('Đơn đã được hủy trước đó.');
            }
            if (! $trip->khoi_hanh_at->isFuture()) {
                $this->fail('Không thể hủy sau khi chuyến khởi hành.');
            }
            if ($b->ve?->da_soat_luc) {
                $this->fail('Vé đã xác nhận lên xe, không thể hủy.');
            }
            $this->bookings->refund($b);
            $b->update(['trang_thai' => 'Cancelled', 'ly_do_huy' => 'Khách hàng hủy vé', 'huy_luc' => now()]);
            $this->seats->release($b->id);
        }, 3);
    }

    private function fail(string $m): never
    {
        throw ValidationException::withMessages(['dat_ve' => $m]);
    }
}
