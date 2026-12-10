<?php

namespace Tests\Feature;

use App\Models\DatVe;
use App\Models\Ghe;
use App\Models\LichChay;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\VnpayAttempt;
use App\Models\Xe;
use App\Services\DatVeService;
use App\Services\VnpayGateway;
use App\Services\VnpayQueryGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VnpayQueryTest extends TestCase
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

    private function attempt(): VnpayAttempt
    {
        $this->actingAs($this->customer)->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY'])->assertRedirect();

        return VnpayAttempt::latest('id')->firstOrFail();
    }

    private function queryResult(VnpayAttempt $a, array $changes = []): array
    {
        $data = array_merge([
            'vnp_ResponseId' => 'QUERY123', 'vnp_Command' => 'querydr', 'vnp_ResponseCode' => '00',
            'vnp_Message' => 'Query Success', 'vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => $a->reference,
            'vnp_Amount' => '18000000', 'vnp_BankCode' => 'NCB',
            'vnp_PayDate' => now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_TransactionNo' => '7654321', 'vnp_TransactionType' => '01', 'vnp_TransactionStatus' => '00',
            'vnp_OrderInfo' => 'Thanh toan ve xe', 'vnp_PromotionCode' => '', 'vnp_PromotionAmount' => '',
        ], $changes);
        $keys = ['vnp_ResponseId', 'vnp_Command', 'vnp_ResponseCode', 'vnp_Message', 'vnp_TmnCode', 'vnp_TxnRef', 'vnp_Amount', 'vnp_BankCode', 'vnp_PayDate', 'vnp_TransactionNo', 'vnp_TransactionType', 'vnp_TransactionStatus', 'vnp_OrderInfo', 'vnp_PromotionCode', 'vnp_PromotionAmount'];
        $data['vnp_SecureHash'] = hash_hmac('sha512', implode('|', array_map(fn ($k) => $data[$k] ?? '', $keys)), 'test-secret-only');

        return $data;
    }

    private function queryUrl(): string
    {
        return '/payment/vnpay/query/'.$this->booking->id;
    }

    public function test_query_success_issues_once_and_late_ipn_is_idempotent(): void
    {
        $a = $this->attempt();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->queryResult($a))]);
        $this->postJson($this->queryUrl())->assertOk()->assertJsonPath('state', 'Succeeded');
        $this->assertSame('Paid', $this->booking->fresh()->trang_thai);
        $this->assertNotNull($this->booking->fresh()->ve);
        $this->postJson($this->queryUrl())->assertOk()->assertJsonPath('state', 'Succeeded');
        Http::assertSentCount(1);
        $data = $this->queryResult($a);
        unset($data['vnp_SecureHash']);
        $data['vnp_SecureHash'] = app(VnpayGateway::class)->sign($data);
        $this->get('/payment/vnpay/ipn?'.http_build_query($data))->assertJsonPath('RspCode', '02');
        $this->assertDatabaseCount('ve', 1);
        Http::assertSent(function ($r) use ($a) {
            $d = $r->data();
            $keys = ['vnp_RequestId', 'vnp_Version', 'vnp_Command', 'vnp_TmnCode', 'vnp_TxnRef', 'vnp_TransactionDate', 'vnp_CreateDate', 'vnp_IpAddr', 'vnp_OrderInfo'];
            $this->assertSame($a->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'), $d['vnp_TransactionDate']);
            $this->assertSame(hash_hmac('sha512', implode('|', array_map(fn ($k) => $d[$k], $keys)), 'test-secret-only'), $d['vnp_SecureHash']);

            return $r->url() === VnpayQueryGateway::ENDPOINT && $r->method() === 'POST';
        });
    }

    public function test_invalid_signature_does_not_change_booking(): void
    {
        $a = $this->attempt();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response(array_merge($this->queryResult($a), ['vnp_SecureHash' => str_repeat('0', 128)]))]);
        $this->postJson($this->queryUrl())->assertUnprocessable()->assertJsonValidationErrors('payment');
        $this->assertSame('Pending', $a->fresh()->status);
        $this->assertNull($this->booking->fresh()->ve);
    }

    public function test_signed_mismatched_responses_are_rejected(): void
    {
        $a = $this->attempt();
        foreach ([['vnp_Amount' => '100'], ['vnp_TmnCode' => 'OTHER'], ['vnp_TxnRef' => 'OTHER'], ['vnp_TransactionType' => '02'], ['vnp_Command' => 'refund'], ['vnp_PayDate' => 'invalid']] as $changes) {
            Cache::flush();
            Http::swap(new Factory);
            Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->queryResult($a, $changes))]);
            $this->postJson($this->queryUrl())->assertUnprocessable();
            $this->assertSame('Pending', $a->fresh()->status);
        }
        $this->assertNull($this->booking->fresh()->ve);
    }

    public function test_query_ok_but_payment_pending_never_issues(): void
    {
        $a = $this->attempt();
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($this->queryResult($a, ['vnp_TransactionStatus' => '01']))]);
        $this->postJson($this->queryUrl())->assertOk()->assertJsonPath('state', 'Pending');
        $this->assertNull($this->booking->fresh()->ve);
        $this->postJson($this->queryUrl())->assertOk()->assertJsonPath('state', 'Pending');
        Http::assertSentCount(1);
    }

    public function test_api_error_timeout_and_malformed_data_leave_order_pending(): void
    {
        $a = $this->attempt();
        foreach ([Http::response(['vnp_ResponseCode' => '91']), Http::response('not json'), Http::response([], 503), Http::failedConnection()] as $response) {
            Cache::flush();
            Http::swap(new Factory);
            Http::fake([VnpayQueryGateway::ENDPOINT => $response]);
            $this->postJson($this->queryUrl())->assertUnprocessable();
            $this->assertSame('Pending', $a->fresh()->status);
        }
        $this->assertNull($this->booking->fresh()->ve);
    }

    public function test_departed_or_cancelled_booking_is_recorded_for_review(): void
    {
        $a = $this->attempt();
        $data = $this->queryResult($a);
        $this->booking->lichChay->update(['ngay_khoi_hanh' => today()->subDay()]);
        Http::swap(new Factory);
        Http::fake([VnpayQueryGateway::ENDPOINT => Http::response($data)]);
        $this->postJson($this->queryUrl())->assertOk()->assertJsonPath('state', 'Review');
        $this->assertSame('Review', $a->fresh()->status);
        $this->assertNull($this->booking->fresh()->ve);
    }

    public function test_queries_old_pending_attempt_even_if_newer_attempt_exists(): void
    {
        $old = $this->attempt();
        $old->update(['expires_at' => now()->subMinute()]);
        $new = $this->attempt();
        $data = $this->queryResult($old, ['vnp_PayDate' => now()->subMinutes(2)->timezone('Asia/Ho_Chi_Minh')->format('YmdHis')]);
        Http::swap(new Factory);
        Http::fake(function ($request) use ($new, $data) {
            return Http::response($request['vnp_TxnRef'] === $new->reference ? $this->queryResult($new, ['vnp_TransactionStatus' => '01']) : $data);
        });
        $this->postJson($this->queryUrl())->assertOk()->assertJsonPath('state', 'Succeeded');
        $this->assertSame('Succeeded', $old->fresh()->status);
    }

    public function test_non_owner_cannot_query_or_view_check_page(): void
    {
        $this->attempt();
        Http::swap(new Factory);
        Http::fake();
        $other = NguoiDung::create(['ho_ten' => 'Other', 'email' => 'other@test.local', 'password' => 'Password123']);
        $this->actingAs($other)->postJson($this->queryUrl())->assertForbidden();
        $this->get('/payment/vnpay/check/'.$this->booking->id)->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_check_page_is_read_only_and_exposes_query_button(): void
    {
        $this->attempt();
        Http::swap(new Factory);
        Http::fake();
        $this->get('/payment/vnpay/check/'.$this->booking->id)->assertOk()->assertSee('data-query-url', false);
        Http::assertNothingSent();
        $this->get('/tickets')->assertOk()->assertSee('Kiểm tra VNPay');
    }
}
