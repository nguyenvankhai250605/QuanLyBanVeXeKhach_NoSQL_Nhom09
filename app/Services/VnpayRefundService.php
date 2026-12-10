<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Models\VnpayAttempt;
use App\Models\VnpayRefund;
use App\Repositories\DatVeRepository;
use App\Repositories\GheRepository;
use App\Repositories\LichChayRepository;
use App\Repositories\VnpayRefundRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VnpayRefundService
{
    public function __construct(private VnpayRefundGateway $gateway, private DatVeRepository $bookings, private LichChayRepository $trips, private GheRepository $seats, private VnpayRefundRepository $refunds) {}

    public function send(int $id, NguoiDung $admin, string $reason, string $ip): VnpayRefund
    {
        $this->authorize($admin);
        if (! app(VnpayGateway::class)->configured()) {
            $this->fail('Chưa cấu hình Merchant VNPay.');
        }
        $original = $this->refunds->attempt($id);
        $refund = DB::transaction(function () use ($original, $admin, $reason) {
            $booking = $this->bookings->find($original->dat_ve_id);
            $this->trips->lock($booking->lich_chay_id);
            $booking = $this->bookings->lock($booking->id);
            $a = $this->refunds->attempt($original->id, true);
            if ($this->refunds->hasRefund($a)) {
                $this->fail('Giao dịch đã có hồ sơ hoàn tiền. Hãy xem chi tiết và tra cứu; không gửi lại yêu cầu.');
            }
            if (! in_array($a->status, ['Succeeded', 'Review'], true) || ! $a->paid_at || ! (int) $a->transaction_no || (int) $a->amount <= 0) {
                $this->fail('Chỉ hoàn giao dịch đã được xác minh thanh toán thành công.');
            }
            if ($a->status === 'Succeeded' && $booking->trang_thai !== 'Cancelled') {
                $this->fail('Đơn đã cấp vé cần được hủy trước khi yêu cầu hoàn tiền.');
            }
            // Review can concern an extra payment; never cancel a booking paid by another attempt.
            if ($a->status === 'Review' && $booking->trang_thai === 'Pending') {
                $this->bookings->status($booking, 'Cancelled');
                $this->seats->release($booking->id);
            }
            $refund = $this->refunds->create($a, [
                'created_by' => $admin->id, 'request_id' => bin2hex(random_bytes(16)), 'status' => 'Sending',
                'amount' => $a->amount, 'reason' => $reason, 'request_date' => now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
                'last_message' => 'Đã tạo yêu cầu hoàn tiền, đang chờ phản hồi VNPay.',
            ]);
            $this->refunds->updateAttempt($a, ['case_status' => 'Processing', 'handled_by' => $admin->id]);
            $this->event($a, $admin->id, 'refund_created', 'Tạo yêu cầu '.$refund->request_id.'; số tiền '.(int) $refund->amount.'đ. Lý do: '.$reason);

            return $refund;
        }, 3);
        // The durable Sending row exists before the external request. Never retry the HTTP mutation.
        $result = $this->gateway->send($refund->load('attempt'), $ip);
        $this->record($refund, $result, $admin->id, 'refund_response');

        return $refund->fresh();
    }

    public function check(int $id, NguoiDung $admin, string $ip): VnpayRefund
    {
        $this->authorize($admin);
        $refund = $this->refunds->forAttempt($id);
        if ($refund->status === 'Succeeded') {
            return $refund;
        }
        DB::transaction(function () use ($refund) {
            $r = $this->refunds->lockRefund($refund->id);
            if (($r->last_checked_at && $r->last_checked_at->gt(now()->subMinute())) || ($r->status === 'Sending' && $r->created_at->gt(now()->subSeconds(30)))) {
                $this->fail('Vui lòng đợi ít nhất 60 giây trước khi tra cứu lại kết quả hoàn tiền.');
            }
            $this->refunds->updateRefund($r, ['last_checked_at' => now()]);
        });
        try {
            $data = app(VnpayQueryGateway::class)->query($refund->attempt, $ip, true, $refund->transaction_no);
            if (($data['vnp_TransactionType'] ?? '') === '02' && $refund->transaction_no && $data['vnp_TransactionNo'] !== $refund->transaction_no) {
                $this->fail('Mã giao dịch hoàn tiền trả về không khớp hồ sơ.');
            }
            $result = $this->gateway->outcome($data);
        } catch (ValidationException $e) {
            $result = ['status' => 'Unknown', 'data' => [], 'message' => $e->errors()['payment'][0] ?? 'Chưa xác minh được kết quả hoàn tiền.'];
        }
        $this->record($refund, $result, $admin->id, 'refund_checked');

        return $refund->fresh();
    }

    private function record(VnpayRefund $original, array $result, int $actor, string $action): void
    {
        DB::transaction(function () use ($original, $result, $actor, $action) {
            $booking = $this->bookings->find($original->attempt->dat_ve_id);
            $this->trips->lock($booking->lich_chay_id);
            $booking = $this->bookings->lock($booking->id);
            $a = $this->refunds->attempt($original->vnpay_attempt_id, true);
            $r = $this->refunds->lockRefund($original->id);
            if ($r->status === 'Succeeded') {
                return;
            }
            $data = $result['data'];
            $fields = ['status' => $result['status'], 'last_message' => $result['message']];
            if ($result['status'] === 'Unknown' && $r->status === 'Processing') {
                $fields['status'] = 'Processing';
            }
            if ($data) {
                $fields['response_code'] = $data['vnp_ResponseCode'];
                $fields['transaction_status'] = $data['vnp_TransactionStatus'] ?? null;
                // Store the refund's number only, never the original payment number.
                if (($data['vnp_TransactionType'] ?? '') === '02' && (int) ($data['vnp_TransactionNo'] ?? 0) > 0) {
                    $fields['transaction_no'] = $data['vnp_TransactionNo'];
                }
            }
            if ($fields['status'] === 'Succeeded') {
                $fields['completed_at'] = now();
                $this->refunds->updateAttempt($a, ['case_status' => 'Closed', 'handled_by' => $actor]);
                // Update only the payment record which belongs to this attempt.
                if ($booking->thanhToan?->provider === 'VNPAY Sandbox' && $booking->thanhToan?->provider_ref === $a->transaction_no) {
                    $this->bookings->refund($booking);
                    $booking->thanhToan->update(['trang_thai' => 'Refunded']);
                }
            }
            $this->refunds->updateRefund($r, $fields);
            $this->event($a, $actor, $action, $result['message'].' Trạng thái hồ sơ hoàn tiền: '.$fields['status']);
        }, 3);
    }

    public function saveNote(int $id, NguoiDung $admin, ?string $note): void
    {
        $this->authorize($admin);
        DB::transaction(function () use ($id, $admin, $note) {
            $a = $this->refunds->attempt($id, true);
            $this->refunds->updateAttempt($a, ['admin_note' => $note, 'handled_by' => $admin->id]);
            $this->event($a, $admin->id, 'note_updated', 'Ghi chú: '.($note ?: '—'));
        });
    }

    private function event(VnpayAttempt $a, int $actor, string $action, string $description): void
    {
        $this->refunds->event($a, $actor, $action, $description);
    }

    private function authorize(NguoiDung $admin): void
    {
        abort_unless($admin->role === 'Admin' && $admin->fresh()->is_active, 403);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
