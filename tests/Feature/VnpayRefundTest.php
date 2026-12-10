<?php

namespace Tests\Feature;

use App\Models\DatVe;
use App\Models\Ghe;
use App\Models\LichChay;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\VnpayAttempt;
use App\Models\VnpayRefund;
use App\Models\Xe;
use App\Services\DatVeService;
use App\Services\VnpayGateway;
use App\Services\VnpayQueryGateway;
use App\Services\VnpayRefundGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VnpayRefundTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $customer;

    private DatVe $booking;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vnpay.tmn_code' => 'TESTCODE', 'vnpay.hash_secret' => 'test-secret-only', 'vnpay.allow_simulation' => false]);
        $this->customer = NguoiDung::create(['ho_ten' => 'Khách VNPay', 'email' => 'vnpay@test.local', 'password' => 'Password123']);
        $route = Tuyen::create(['diem_di' => 'Hà Nội', 'diem_den' => 'Hải Phòng', 'is_active' => true]);
        $bus = Xe::create(['bien_so' => '51B-77777', 'loai_xe' => 'Ghế', 'so_tang' => 1, 'so_ghe' => 2, 'is_active' => true]);
        $seat = Ghe::create(['xe_id' => $bus->id, 'so_ghe' => 'A01', 'tang' => 1]);
        Ghe::create(['xe_id' => $bus->id, 'so_ghe' => 'A02', 'tang' => 1]);
        $trip = LichChay::create(['tuyen_id' => $route->id, 'xe_id' => $bus->id, 'ngay_khoi_hanh' => today()->addDay(), 'gio_khoi_hanh' => '08:00', 'gia_ve' => 180000, 'trang_thai' => 'Open']);
        $this->booking = app(DatVeService::class)->book($this->customer, ['lich_chay_id' => $trip->id, 'ghe_ids' => [$seat->id]]);
    }

    private function paidAttempt(bool $review = true): VnpayAttempt
    {
        $this->actingAs($this->customer)->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY'])->assertRedirect();
        $a = VnpayAttempt::latest('id')->firstOrFail();
        $data = ['vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => $a->reference, 'vnp_Amount' => '18000000', 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => '987654', 'vnp_PayDate' => now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis')];
        if ($review) {
            $this->booking->lichChay->update(['ngay_khoi_hanh' => today()->subDay()]);
        }
        $data['vnp_SecureHash'] = app(VnpayGateway::class)->sign($data);
        $this->get('/payment/vnpay/ipn?'.http_build_query($data))->assertJsonPath('RspCode', '00');

        return $a->fresh();
    }

    private function asAdmin(): NguoiDung
    {
        $admin = NguoiDung::firstOrCreate(['email' => 'admin-refund@test.local'], ['ho_ten' => 'Admin', 'password' => 'Password123', 'role' => 'Admin']);
        $this->actingAs($admin);

        return $admin;
    }

    private function responseFor(VnpayAttempt $a, array $changes = [], bool $query = false): array
    {
        $d = array_merge(['vnp_ResponseId' => 'REFUND123', 'vnp_Command' => $query ? 'querydr' : 'refund', 'vnp_ResponseCode' => '00', 'vnp_Message' => 'Success', 'vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => $a->reference, 'vnp_Amount' => '18000000', 'vnp_BankCode' => 'NCB', 'vnp_PayDate' => now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'), 'vnp_TransactionNo' => '888888', 'vnp_TransactionType' => '02', 'vnp_TransactionStatus' => '00', 'vnp_OrderInfo' => 'Hoan tien don'], $changes);
        $keys = ['vnp_ResponseId', 'vnp_Command', 'vnp_ResponseCode', 'vnp_Message', 'vnp_TmnCode', 'vnp_TxnRef', 'vnp_Amount', 'vnp_BankCode', 'vnp_PayDate', 'vnp_TransactionNo', 'vnp_TransactionType', 'vnp_TransactionStatus', 'vnp_OrderInfo'];
        if ($query) {
            $keys[] = 'vnp_PromotionCode';
            $keys[] = 'vnp_PromotionAmount';
        }
        $d['vnp_SecureHash'] = hash_hmac('sha512', implode('|', array_map(fn ($k) => $d[$k] ?? '', $keys)), 'test-secret-only');

        return $d;
    }

    private function sendUrl(VnpayAttempt $a): string
    {
        return '/admin/vnpay/'.$a->id.'/refund';
    }

    private function checkUrl(VnpayAttempt $a): string
    {
        return $this->sendUrl($a).'/check';
    }

    public function test_full_refund_and_signature_and_duplicate_protection(): void
    {
        $a = $this->paidAttempt();
        $admin = $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a))]);
        $this->post($this->sendUrl($a), ['reason' => 'Chuyen da khoi hanh', 'amount' => 1])->assertRedirect();
        $r = $a->refund()->firstOrFail();
        $this->assertSame('Succeeded', $r->status);
        $this->assertSame('180000', $r->amount);
        $this->assertSame('Cancelled', $this->booking->fresh()->trang_thai);
        $this->assertNull($this->booking->fresh()->ve);
        $this->assertSame('Closed', $a->fresh()->case_status);
        $this->assertSame(2, $a->events()->count());
        $this->postJson($this->sendUrl($a), ['reason' => 'Gui lan hai'])->assertUnprocessable();
        Http::assertSentCount(1);
        Http::assertSent(function ($request) use ($r, $a, $admin) {
            $d = $request->data();
            $keys = ['vnp_RequestId', 'vnp_Version', 'vnp_Command', 'vnp_TmnCode', 'vnp_TransactionType', 'vnp_TxnRef', 'vnp_Amount', 'vnp_TransactionNo', 'vnp_TransactionDate', 'vnp_CreateBy', 'vnp_CreateDate', 'vnp_IpAddr', 'vnp_OrderInfo'];
            $this->assertSame('refund', $d['vnp_Command']);
            $this->assertSame('02', $d['vnp_TransactionType']);
            $this->assertSame('18000000', $d['vnp_Amount']);
            $this->assertSame($r->request_id, $d['vnp_RequestId']);
            $this->assertSame($a->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'), $d['vnp_TransactionDate']);
            $this->assertSame('admin'.$admin->id, $d['vnp_CreateBy']);
            $this->assertSame(hash_hmac('sha512', implode('|', array_map(fn ($k) => $d[$k], $keys)), 'test-secret-only'), $d['vnp_SecureHash']);

            return $request->method() === 'POST';
        });
        $this->actingAs($this->customer)->get('/tickets')->assertOk()->assertSee('Đã hoàn tiền qua VNPay');
        $this->get('/payment/vnpay/status/'.$this->booking->id)->assertJsonPath('state', 'Refunded');
    }

    public function test_processing_is_not_completed_and_query_can_confirm_refund(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a, ['vnp_TransactionStatus' => '05']))]);
        $this->post($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertRedirect();
        $this->assertSame('Processing', $a->refund()->first()->status);
        $this->assertNull($a->refund()->first()->completed_at);
        $this->travel(61)->seconds();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a, [], true))]);
        $this->post($this->checkUrl($a))->assertRedirect();
        $this->assertSame('Succeeded', $a->refund()->first()->status, $a->refund()->first()->last_message);
        Http::assertSent(fn ($r) => $r['vnp_Command'] === 'querydr' && $r['vnp_TransactionNo'] === '888888');
    }

    public function test_timeout_does_not_resend_or_mark_refunded(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::failedConnection()]);
        $this->post($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertRedirect();
        $this->assertSame('Unknown', $a->refund()->first()->status);
        $this->postJson($this->sendUrl($a), ['reason' => 'Thu gui lai'])->assertUnprocessable();
        $this->assertDatabaseCount('vnpay_refunds', 1);
        $this->assertNull($a->refund()->first()->completed_at);
    }

    public function test_invalid_signature_or_mismatched_refund_data_never_completes(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        foreach ([['vnp_TmnCode' => 'OTHER'], ['vnp_TxnRef' => 'OTHER'], ['vnp_Amount' => '100'], ['vnp_TransactionType' => '01'], ['vnp_SecureHash' => 'bad']] as $changes) {
            $data = $this->responseFor($a, $changes);
            if (isset($changes['vnp_SecureHash'])) {
                $data['vnp_SecureHash'] = 'bad';
            }
            Http::swap(new Factory);
            Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($data)]);
            $r = VnpayRefund::create(['vnpay_attempt_id' => $a->id, 'created_by' => auth()->id(), 'request_id' => bin2hex(random_bytes(16)), 'status' => 'Sending', 'amount' => $a->amount, 'reason' => 'Khong the cap ve', 'request_date' => now()->format('YmdHis')]);
            $result = app(VnpayRefundGateway::class)->send($r, '127.0.0.1');
            $this->assertSame('Unknown', $result['status']);
            $r->delete();
        }
    }

    public function test_only_admin_can_view_update_send_and_check(): void
    {
        $a = $this->paidAttempt();
        Http::swap(new Factory);
        Http::fake();
        foreach (['Guest', 'Staff'] as $role) {
            $this->customer->update(['role' => $role]);
            $this->actingAs($this->customer->fresh());
            $this->get('/admin/vnpay/'.$a->id)->assertForbidden();
            $this->postJson($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertForbidden();
            $this->postJson($this->checkUrl($a))->assertForbidden();
        }
        Http::assertNothingSent();
    }

    public function test_pending_payment_and_live_ticket_cannot_be_refunded(): void
    {
        $a = $this->paidAttempt(false);
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake();
        $this->postJson($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertUnprocessable();
        $a->update(['status' => 'Pending']);
        $this->postJson($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_cancel_paid_ticket_waits_for_actual_refund(): void
    {
        $a = $this->paidAttempt(false);
        $this->post('/tickets/'.$this->booking->id.'/cancel')->assertRedirect();
        $this->assertSame('RefundPending', $this->booking->fresh()->thanhToan->trang_thai);
        $this->get('/tickets')->assertSee('Chờ xử lý hoàn tiền');
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a))]);
        $this->post($this->sendUrl($a), ['reason' => 'Khach yeu cau huy ve'])->assertRedirect();
        $this->assertSame('Refunded', $this->booking->fresh()->thanhToan->trang_thai);
    }

    public function test_original_payment_query_is_not_proof_of_refund(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response(['vnp_ResponseCode' => '02'])]);
        $this->post($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertRedirect();
        $this->travel(61)->seconds();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a, ['vnp_TransactionType' => '01', 'vnp_TransactionNo' => '987654'], true))]);
        $this->post($this->checkUrl($a))->assertRedirect();
        $this->assertSame('Unknown', $a->refund()->first()->status);
        $this->assertNull($a->refund()->first()->completed_at);
    }

    public function test_api_rejection_and_malformed_response_are_not_success(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a, ['vnp_ResponseCode' => '95']))]);
        $this->post($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertRedirect();
        $this->assertSame('Rejected', $a->refund()->first()->status);
        $this->assertNull($a->refund()->first()->completed_at);
    }

    public function test_case_notes_and_detail_render_and_cannot_close_unresolved_refund(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        $this->get('/admin/vnpay/'.$a->id)->assertOk()->assertSee('Xử lý hoàn tiền')->assertDontSee('name="case_status"', false);
        $this->post('/admin/vnpay/'.$a->id.'/case', ['admin_note' => 'Da lien he khach hang'])->assertRedirect();
        $this->assertSame('Open', $a->fresh()->case_status);
        $this->assertSame('Da lien he khach hang', $a->fresh()->admin_note);
        $this->postJson('/admin/vnpay/'.$a->id.'/case', ['case_status' => 'Closed', 'admin_note' => 'Dong'])->assertUnprocessable();
        $this->assertSame(1, $a->events()->count());
        $this->get('/admin/vnpay')->assertOk()->assertSee('Chi tiết');
    }

    public function test_refunding_duplicate_payment_preserves_the_valid_ticket(): void
    {
        $paid = $this->paidAttempt(false);
        $extra = VnpayAttempt::create(['dat_ve_id' => $this->booking->id, 'reference' => 'VXEXTRAREFUND', 'amount' => 180000, 'status' => 'Review', 'expires_at' => now()->addMinutes(15), 'paid_at' => now(), 'transaction_no' => '987655', 'response_code' => '00', 'transaction_status' => '00', 'review_reason' => 'Don da duoc thanh toan']);
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($extra))]);
        $this->post($this->sendUrl($extra), ['reason' => 'Hoan giao dich thanh toan trung'])->assertRedirect();
        $this->assertSame('Succeeded', $extra->refund()->first()->status);
        $this->assertSame('Paid', $this->booking->fresh()->trang_thai);
        $this->assertSame('Success', $this->booking->fresh()->thanhToan->trang_thai);
        $this->assertSame($paid->transaction_no, $this->booking->fresh()->thanhToan->provider_ref);
        $this->assertNotNull($this->booking->fresh()->ve);
    }

    public function test_unsigned_success_and_malformed_json_are_unknown(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        $r = VnpayRefund::create(['vnpay_attempt_id' => $a->id, 'created_by' => auth()->id(), 'request_id' => bin2hex(random_bytes(16)), 'status' => 'Sending', 'amount' => $a->amount, 'reason' => 'Khong the cap ve', 'request_date' => now()->format('YmdHis')]);
        foreach ([Http::response(['vnp_ResponseCode' => '00']), Http::response('<html>Unavailable</html>'), Http::response([], 503)] as $response) {
            Http::swap(new Factory);
            Http::fake([VnpayQueryGateway::ENDPOINT => $response]);
            $this->assertSame('Unknown', app(VnpayRefundGateway::class)->send($r, '127.0.0.1')['status']);
        }
    }

    public function test_query_cannot_complete_a_different_refund_transaction(): void
    {
        $a = $this->paidAttempt();
        $this->asAdmin();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a, ['vnp_TransactionStatus' => '05']))]);
        $this->post($this->sendUrl($a), ['reason' => 'Khong the cap ve'])->assertRedirect();
        $this->travel(61)->seconds();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->responseFor($a, ['vnp_TransactionNo' => '999999'], true))]);
        $this->post($this->checkUrl($a))->assertRedirect();
        $this->assertSame('Processing', $a->refund()->first()->status);
        $this->assertNull($a->refund()->first()->completed_at);
        $this->assertSame('888888', $a->refund()->first()->transaction_no);
    }

    public function test_admin_list_groups_attempts_before_pagination_and_keeps_refund_action(): void
    {
        $a = $this->paidAttempt();
        $admin = $this->asAdmin();
        VnpayRefund::create(['vnpay_attempt_id' => $a->id, 'created_by' => $admin->id, 'request_id' => bin2hex(random_bytes(16)), 'status' => 'Processing', 'amount' => $a->amount, 'reason' => 'Khong the cap ve', 'request_date' => now()->format('YmdHis')]);
        for ($i = 0; $i < 16; $i++) {
            VnpayAttempt::create(['dat_ve_id' => $this->booking->id, 'reference' => 'VXGROUP'.$i, 'amount' => 180000, 'status' => 'Pending', 'expires_at' => now()->subMinute()]);
        }
        $other = DatVe::create(['nguoi_dung_id' => $this->customer->id, 'lich_chay_id' => $this->booking->lich_chay_id, 'tong_tien' => 180000, 'trang_thai' => 'Pending']);
        VnpayAttempt::create(['dat_ve_id' => $other->id, 'reference' => 'VXOTHERBOOKING', 'amount' => 180000, 'status' => 'Pending', 'expires_at' => now()->addMinutes(10)]);
        $response = $this->get('/admin/vnpay')->assertOk()->assertSee('Đang xử lý hoàn tiền')->assertSee('17 lần thanh toán');
        $this->assertSame(2, $response->viewData('items')->total());
        $this->assertSame(1, substr_count($response->getContent(), 'data-booking-id="'.$this->booking->id.'"'));
        $response->assertSee(route('admin.vnpay.show', $a->id), false);
        $this->get('/admin/vnpay/'.$a->id)->assertOk()->assertSee('Lịch sử thanh toán của đơn (17 lần)')->assertSee('VXGROUP15');
    }

    public function test_refund_processing_messages_explain_vnpay_status_without_marking_complete(): void
    {
        $a = $this->paidAttempt();
        foreach (['05' => 'đang xử lý yêu cầu', '06' => 'đã gửi yêu cầu hoàn tiền sang ngân hàng'] as $status => $text) {
            $result = app(VnpayRefundGateway::class)->outcome($this->responseFor($a, ['vnp_TransactionStatus' => $status]));
            $this->assertSame('Processing', $result['status']);
            $this->assertStringContainsString($text, $result['message']);
            $this->assertStringContainsString($status, $result['message']);
        }
    }
}
