<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Models\VnpayAttempt;
use App\Repositories\DatVeRepository;
use App\Repositories\GheRepository;
use App\Repositories\LichChayRepository;
use App\Repositories\VnpayRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VnpayService
{
    public function __construct(private VnpayGateway $gateway, private VnpayRepository $attempts, private DatVeRepository $bookings, private LichChayRepository $trips, private GheRepository $seats) {}

    public function start(int $id, NguoiDung $user, string $ip): string
    {
        $original = app(DatVeService::class)->owned($id, $user->id);
        app(HoldService::class)->releaseTrip($original->lich_chay_id);
        if (! $this->gateway->configured()) {
            $this->fail('Chưa cấu hình VNPAY Sandbox. Vui lòng liên hệ quản trị viên.');
        }

        return DB::transaction(function () use ($original, $id, $user, $ip) {
            $trip = $this->trips->lock($original->lich_chay_id);
            $b = $this->bookings->lock($id);
            if (! $user->fresh()->is_active || $b->trang_thai !== 'Pending' || ! $trip->khoi_hanh_at->isFuture() || $trip->trang_thai !== 'Open') {
                $this->fail('Đơn không còn đủ điều kiện thanh toán. Vui lòng kiểm tra trong Vé của tôi.');
            }
            if ($this->attempts->hasReview($id)) {
                $this->fail('Đơn có giao dịch cần đối soát. Vui lòng liên hệ quản trị viên.');
            }
            if ((int) $b->tong_tien <= 0 || (int) $b->tong_tien * 100 > 999999999999) {
                $this->fail('Số tiền không hợp lệ.');
            }
            $a = $this->attempts->pending($id);
            if (! $a) {
                $expires = now()->addMinutes(15)->min($trip->khoi_hanh_at);
                if ($b->het_han_luc) {
                    $expires = $expires->min($b->het_han_luc);
                }
                if (now()->diffInSeconds($expires, false) < 60) {
                    $this->fail('Chuyến sắp khởi hành, không thể tạo thanh toán mới.');
                }
                $a = $this->attempts->create(['dat_ve_id' => $id, 'reference' => 'VX'.strtoupper(bin2hex(random_bytes(12))), 'amount' => $b->tong_tien, 'expires_at' => $expires]);
            }

            return $this->gateway->checkoutUrl($a, $ip);
        }, 3);
    }

    public function ipn(array $query): array
    {
        $data = $this->gateway->verified($query);
        if (! $data) {
            return $this->reply('97', 'Invalid signature or data');
        }

        return $this->confirmVerified($data);
    }

    private function confirmVerified(array $data): array
    {
        $original = $this->attempts->find($data['vnp_TxnRef']);
        if (! $original) {
            return $this->reply('01', 'Order not found');
        }

        return DB::transaction(function () use ($data, $original) {
            // Same lock order as booking, cancellation and simulated payment.
            $originalBooking = $this->bookings->find($original->dat_ve_id);
            $trip = $this->trips->lock($originalBooking->lich_chay_id);
            $b = $this->bookings->lock($original->dat_ve_id);
            $a = $this->attempts->lock($original->reference);
            if ((int) $data['vnp_Amount'] !== (int) $a->amount * 100 || (int) $b->tong_tien !== (int) $a->amount) {
                return $this->reply('04', 'Invalid amount');
            }
            if (in_array($a->status, ['Succeeded', 'Failed', 'Review'], true)) {
                return $this->reply('02', 'Order already confirmed');
            }
            $success = $data['vnp_ResponseCode'] === '00' && $data['vnp_TransactionStatus'] === '00';
            $fields = ['response_code' => $data['vnp_ResponseCode'], 'transaction_status' => $data['vnp_TransactionStatus']];
            if (! $success) {
                $this->attempts->update($a, $fields + ['status' => 'Failed']);

                return $this->reply('00', 'Confirm success');
            }
            if ((int) $data['vnp_TransactionNo'] <= 0 || empty($data['vnp_PayDate'])) {
                return $this->reply('99', 'Invalid payment details');
            }
            if ($this->attempts->otherTransaction($data['vnp_TransactionNo'], $a->id)) {
                return $this->reply('99', 'Transaction already used');
            }
            $paid = Carbon::createFromFormat('YmdHis', $data['vnp_PayDate'], 'Asia/Ho_Chi_Minh');
            $fields += ['transaction_no' => $data['vnp_TransactionNo'], 'paid_at' => $paid];
            $reason = null;
            if ($b->trang_thai !== 'Pending') {
                $reason = 'Đơn đã hủy hoặc đã thanh toán bằng giao dịch khác.';
            } elseif ($b->het_han_luc && $b->het_han_luc->lte(now())) {
                $reason = 'Đơn đã hết thời hạn giữ ghế; cần đối soát thanh toán.';
            } elseif (! $b->nguoiDung->is_active) {
                $reason = 'Tài khoản đã bị khóa.';
            } elseif (! $trip->khoi_hanh_at->isFuture() || $trip->trang_thai === 'Cancelled') {
                $reason = 'Chuyến đã khởi hành hoặc đã hủy.';
            } elseif ($paid->gt($a->expires_at) || $paid->lt($a->created_at->copy()->subMinutes(5))) {
                $reason = 'Thời điểm thanh toán nằm ngoài thời hạn của yêu cầu.';
            } elseif ($this->seats->heldForBooking($b->id) !== $b->chiTiets()->count() || ! $b->chiTiets()->exists()) {
                $reason = 'Ghế của đơn không còn được giữ đầy đủ.';
            }
            if ($reason) {
                $this->attempts->update($a, $fields + ['status' => 'Review', 'review_reason' => $reason]);

                return $this->reply('00', 'Received for review');
            }
            $this->bookings->pay($b, ['provider' => 'VNPAY Sandbox', 'provider_ref' => $data['vnp_TransactionNo']]);
            $this->bookings->status($b, 'Paid');
            $this->bookings->issue($b, 'VE'.now()->format('ymd').Str::upper(Str::random(12)));
            $this->attempts->update($a, $fields + ['status' => 'Succeeded']);

            return $this->reply('00', 'Confirm success');
        }, 3);
    }

    public function reconcile(int $id, int $userId, string $ip): array
    {
        app(DatVeService::class)->owned($id, $userId);
        $state = $this->status($id, $userId);
        if (in_array($state['state'], ['Succeeded', 'Review'], true)) {
            return $state;
        }
        $attempts = VnpayAttempt::where('dat_ve_id', $id)->where('status', 'Pending')->latest('id')->limit(10)->get();
        if ($attempts->isEmpty()) {
            return $state + ['message' => 'Đơn chưa có yêu cầu VNPay đang chờ xác nhận.'];
        }
        $message = 'VNPay chưa xác nhận thanh toán thành công. Không thanh toán lại nếu bạn đã hoàn tất tại cổng.';
        foreach ($attempts as $attempt) {
            if (! Cache::add('vnpay-query:'.$attempt->id, true, 60)) {
                $message = 'Vui lòng đợi 60 giây giữa các lần truy vấn VNPay.';

                continue;
            }
            $data = app(VnpayQueryGateway::class)->query($attempt, $ip);
            // Query success (ResponseCode=00) alone does not mean payment success.
            if (in_array($data['vnp_TransactionStatus'], ['00', '02'], true)) {
                $result = $this->confirmVerified($data);
                if (! in_array($result['RspCode'], ['00', '02'], true)) {
                    $this->fail('Kết quả VNPay chưa được ghi nhận. Vui lòng liên hệ quản trị viên, không thanh toán lại.');
                }
            } else {
                $message = 'VNPay chưa xác nhận thanh toán thành công (trạng thái '.$data['vnp_TransactionStatus'].'). Vui lòng kiểm tra lại sau.';
            }
            $state = $this->status($id, $userId);
            if (in_array($state['state'], ['Succeeded', 'Review'], true)) {
                return $state;
            }
        }

        return $this->status($id, $userId) + ['message' => $message];
    }

    public function returned(array $query, int $userId)
    {
        $data = $this->gateway->verified($query);
        abort_unless($data, 403, 'Kết quả VNPAY không hợp lệ.');
        $a = $this->attempts->find($data['vnp_TxnRef']);
        abort_unless($a, 404);
        $b = app(DatVeService::class)->owned($a->dat_ve_id, $userId);
        abort_unless((int) $data['vnp_Amount'] === (int) $a->amount * 100, 403);

        return ['booking' => $b, 'attempt' => $a, 'returnCode' => $data['vnp_ResponseCode']];
    }

    public function status(int $id, int $userId): array
    {
        $b = app(DatVeService::class)->owned($id, $userId);
        $a = $this->attempts->latest($id);
        $refunded = $b->vnpayAttempts->contains(fn ($attempt) => $attempt->refund?->status === 'Succeeded');
        $state = $refunded && $b->trang_thai === 'Cancelled' ? 'Refunded' : ($this->attempts->hasReview($id) ? 'Review' : (in_array($b->trang_thai, ['Paid', 'Issued'], true) && $b->ve ? 'Succeeded' : ($b->trang_thai === 'Cancelled' ? 'Cancelled' : ($a?->status ?? 'Pending'))));
        if ($state === 'Pending' && $a && $a->expires_at->isPast()) {
            $state = 'Expired';
        }

        return ['state' => $state, 'success_url' => $state === 'Succeeded' ? route('payment.success', ['datVeId' => $id]) : null];
    }

    private function reply(string $code, string $message): array
    {
        return ['RspCode' => $code, 'Message' => $message];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
