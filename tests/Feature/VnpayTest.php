<?php

namespace Tests\Feature;

use App\Models\DatVe;
use App\Models\Ghe;
use App\Models\LichChay;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\VnpayAttempt;
use App\Models\Xe;
use App\Repositories\DatVeRepository;
use App\Services\DatVeService;
use App\Services\VnpayGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VnpayTest extends TestCase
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

    private function start(): VnpayAttempt
    {
        $this->actingAs($this->customer)->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY'])->assertRedirect();

        return VnpayAttempt::latest('id')->firstOrFail();
    }

    private function data(VnpayAttempt $a, array $changes = []): array
    {
        $data = array_merge(['vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => $a->reference, 'vnp_Amount' => '18000000', 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => '123456', 'vnp_PayDate' => now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'), 'vnp_OrderInfo' => 'Thanh toan ve xe', 'vnp_BankCode' => 'NCB'], $changes);
        $data['vnp_SecureHash'] = app(VnpayGateway::class)->sign($data);

        return $data;
    }

    private function ipn(array $data)
    {
        return $this->get('/payment/vnpay/ipn?'.http_build_query($data));
    }

    public function test_checkout_redirect_signed_amount_and_pending_reuse(): void
    {
        $response = $this->actingAs($this->customer)->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY', 'tong_tien' => 1]);
        $url = $response->headers->get('Location');
        $this->assertStringStartsWith('https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $q);
        $this->assertSame('18000000', $q['vnp_Amount']);
        $this->assertSame('2.1.0', $q['vnp_Version']);
        $hash = $q['vnp_SecureHash'];
        unset($q['vnp_SecureHash']);
        ksort($q);
        $this->assertSame(hash_hmac('sha512', http_build_query($q, '', '&', PHP_QUERY_RFC1738), 'test-secret-only'), $hash);
        $this->assertSame(now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHi'), substr($q['vnp_CreateDate'], 0, 12));
        $first = VnpayAttempt::first();
        $this->start();
        $this->assertDatabaseCount('vnpay_attempts', 1);
        $this->assertSame($first->reference, VnpayAttempt::first()->reference);
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_invalid_signature_merchant_and_array_data_are_rejected(): void
    {
        $g = app(VnpayGateway::class);
        $this->assertSame('vnp_A=a+b%2Bc&vnp_B=%2F', $g->canonical(['vnp_B' => '/', 'vnp_A' => 'a b+c']));
        $a = $this->start();
        $q = $this->data($a);
        $q['vnp_Amount'] = '1';
        $this->ipn($q)->assertJson(['RspCode' => '97']);
        $q = $this->data($a);
        unset($q['vnp_SecureHash']);
        $this->ipn($q)->assertJson(['RspCode' => '97']);
        $this->ipn($this->data($a, ['vnp_TmnCode' => 'WRONG']))->assertJson(['RspCode' => '97']);
        $q = $this->data($a);
        $q['vnp_TxnRef'] = ['bad'];
        $this->ipn($q)->assertJson(['RspCode' => '97']);
        $this->assertDatabaseCount('thanh_toan', 0);
    }

    public function test_valid_ipn_issues_once_without_browser_session(): void
    {
        $a = $this->start();
        $q = $this->data($a);
        $this->post('/account/logout');
        $this->ipn($q)->assertJson(['RspCode' => '00']);
        $this->ipn($q)->assertJson(['RspCode' => '02']);
        $this->assertDatabaseHas('dat_ve', ['id' => $this->booking->id, 'trang_thai' => 'Paid']);
        $this->assertDatabaseHas('thanh_toan', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY Sandbox', 'provider_ref' => '123456', 'so_tien' => 180000]);
        $this->assertDatabaseCount('ve', 1);
        $this->assertDatabaseCount('thanh_toan', 1);
        $this->assertSame('Succeeded', $a->fresh()->status);
    }

    public function test_browser_return_never_marks_paid_then_status_follows_ipn(): void
    {
        $a = $this->start();
        $q = $this->data($a);
        $this->get('/payment/vnpay/return?'.http_build_query($q))->assertOk()->assertSee('Đang kiểm tra thanh toán');
        $this->assertDatabaseCount('ve', 0);
        $this->assertSame('Pending', $this->booking->fresh()->trang_thai);
        $this->get('/payment/vnpay/status/'.$this->booking->id)->assertJson(['state' => 'Pending']);
        $this->ipn($q)->assertJson(['RspCode' => '00']);
        $this->get('/payment/vnpay/status/'.$this->booking->id)->assertJson(['state' => 'Succeeded', 'success_url' => route('payment.success', ['datVeId' => $this->booking->id])]);
        $this->get('/payment/success?datVeId='.$this->booking->id)->assertOk()->assertSee('VNPAY xác nhận');
    }

    public function test_gateway_cancellation_does_not_issue_and_allows_retry(): void
    {
        $a = $this->start();
        $q = $this->data($a, ['vnp_ResponseCode' => '24', 'vnp_TransactionStatus' => '02', 'vnp_TransactionNo' => '0']);
        $this->ipn($q)->assertJson(['RspCode' => '00']);
        $this->ipn($q)->assertJson(['RspCode' => '02']);
        $this->assertDatabaseCount('ve', 0);
        $this->assertSame('Pending', $this->booking->fresh()->trang_thai);
        $this->get('/payment/vnpay/status/'.$this->booking->id)->assertJson(['state' => 'Failed']);
        $new = $this->start();
        $this->assertNotSame($a->reference, $new->reference);
    }

    public function test_both_success_codes_required(): void
    {
        $a = $this->start();
        $this->ipn($this->data($a, ['vnp_TransactionStatus' => '01']))->assertJson(['RspCode' => '00']);
        $this->assertSame('Failed', $a->fresh()->status);
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_wrong_amount_and_unknown_order_do_not_update(): void
    {
        $a = $this->start();
        $this->ipn($this->data($a, ['vnp_Amount' => '100']))->assertJson(['RspCode' => '04']);
        $this->ipn($this->data($a, ['vnp_TxnRef' => 'UNKNOWN']))->assertJson(['RspCode' => '01']);
        $this->assertSame('Pending', $a->fresh()->status);
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_cancelled_booking_with_money_goes_to_review(): void
    {
        $a = $this->start();
        app(DatVeService::class)->cancel($this->booking->id, $this->customer->id);
        $this->ipn($this->data($a))->assertJson(['RspCode' => '00']);
        $this->assertSame('Review', $a->fresh()->status);
        $this->assertDatabaseCount('ve', 0);
        $this->assertDatabaseCount('giu_ghe', 0);
        $this->get('/payment/vnpay/status/'.$this->booking->id)->assertJson(['state' => 'Review']);
    }

    public function test_delayed_ipn_accepts_payment_made_before_expiry(): void
    {
        // This scenario expires a payment attempt while the booking hold is still valid.
        $this->booking->update(['het_han_luc' => now()->addHour()]);
        $a = $this->start();
        $q = $this->data($a);
        $this->travel(20)->minutes();
        $this->ipn($q)->assertJson(['RspCode' => '00']);
        $this->assertSame('Succeeded', $a->fresh()->status);
    }

    public function test_payment_after_expiry_goes_to_review_and_blocks_new_checkout(): void
    {
        $a = $this->start();
        $this->travel(20)->minutes();
        $this->ipn($this->data($a))->assertJson(['RspCode' => '00']);
        $this->assertSame('Review', $a->fresh()->status);
        $this->actingAs($this->customer)->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY'])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_expired_attempt_can_retry_with_new_reference(): void
    {
        // This scenario expires a payment attempt while the booking hold is still valid.
        $this->booking->update(['het_han_luc' => now()->addHour()]);
        $a = $this->start();
        $this->travel(16)->minutes();
        $this->get('/payment/vnpay/status/'.$this->booking->id)->assertJson(['state' => 'Expired']);
        $new = $this->start();
        $this->assertNotSame($a->reference, $new->reference);
        $this->assertDatabaseCount('giu_ghe', 1);
    }

    public function test_same_bank_transaction_cannot_pay_another_booking(): void
    {
        $a = $this->start();
        $this->ipn($this->data($a))->assertJson(['RspCode' => '00']);
        $seat = Ghe::where('so_ghe', 'A02')->first();
        $this->booking = app(DatVeService::class)->book($this->customer, ['lich_chay_id' => $this->booking->lich_chay_id, 'ghe_ids' => [$seat->id]]);
        $other = $this->start();
        $this->ipn($this->data($other))->assertJson(['RspCode' => '99']);
        $this->assertDatabaseCount('ve', 1);
    }

    public function test_other_customer_cannot_start_return_or_status(): void
    {
        $a = $this->start();
        $other = NguoiDung::create(['ho_ten' => 'Khác', 'email' => 'other@test.local', 'password' => 'Password123']);
        $this->actingAs($other)->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY'])->assertForbidden();
        $this->get('/payment/vnpay/status/'.$this->booking->id)->assertForbidden();
        $this->get('/payment/vnpay/return?'.http_build_query($this->data($a)))->assertForbidden();
    }

    public function test_unconfigured_checkout_fails_without_creating_attempt(): void
    {
        config(['vnpay.tmn_code' => '', 'vnpay.hash_secret' => '']);
        $this->actingAs($this->customer)->get('/payment?datVeId='.$this->booking->id)->assertOk()->assertSee('chưa được cấu hình');
        $this->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => 'VNPAY'])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('vnpay_attempts', 0);
        $this->get('/payment/vnpay/ipn')->assertJson(['RspCode' => '97']);
    }

    public function test_simulation_bypass_is_disabled_and_vnpay_cannot_be_paid_directly(): void
    {
        foreach (['Momo', 'BankTransfer', 'Demo'] as $provider) {
            $this->actingAs($this->customer)->post('/payment', ['dat_ve_id' => $this->booking->id, 'provider' => $provider])->assertSessionHasErrors('dat_ve');
        }
        config(['vnpay.allow_simulation' => true]);
        try {
            app(DatVeService::class)->pay($this->booking->id, $this->customer->id, ['provider' => 'VNPAY']);
            $this->fail('Expected validation');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dat_ve', $e->errors());
        }$this->assertDatabaseCount('ve', 0);
    }

    public function test_only_admin_can_view_payment_monitor(): void
    {
        $this->actingAs($this->customer)->get('/admin/vnpay')->assertForbidden();
        $this->customer->update(['role' => 'Admin']);
        $this->get('/admin/vnpay')->assertOk();
    }

    public function test_invalid_return_and_missing_transaction_details_not_paid(): void
    {
        $a = $this->start();
        $q = $this->data($a);
        $q['vnp_Amount'] = '2';
        $this->get('/payment/vnpay/return?'.http_build_query($q))->assertForbidden();
        $this->ipn($this->data($a, ['vnp_PayDate' => '', 'vnp_TransactionNo' => '0']))->assertJson(['RspCode' => '99']);
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_missing_reservation_is_reviewed_without_issue(): void
    {
        $a = $this->start();
        DB::table('giu_ghe')->where('dat_ve_id', $this->booking->id)->delete();
        $this->ipn($this->data($a))->assertJson(['RspCode' => '00']);
        $this->assertSame('Review', $a->fresh()->status);
        $this->assertDatabaseCount('ve', 0);
    }

    public function test_two_successful_attempts_do_not_issue_twice(): void
    {
        // This scenario expires a payment attempt while the booking hold is still valid.
        $this->booking->update(['het_han_luc' => now()->addHour()]);
        $first = $this->start();
        $oldData = $this->data($first);
        $this->travel(16)->minutes();
        $second = $this->start();
        $this->ipn($oldData)->assertJson(['RspCode' => '00']);
        $this->ipn($this->data($second, ['vnp_TransactionNo' => '654321']))->assertJson(['RspCode' => '00']);
        $this->assertSame('Review', $second->fresh()->status);
        $this->assertDatabaseCount('ve', 1);
        $this->assertDatabaseCount('thanh_toan', 1);
    }

    public function test_failed_ticket_write_rolls_back_payment_and_ipn_can_retry(): void
    {
        $a = $this->start();
        $this->partialMock(DatVeRepository::class, function ($mock) {
            $mock->shouldReceive('issue')->once()->andThrow(new \RuntimeException('Test write failure'));
        });
        $this->ipn($this->data($a))->assertJson(['RspCode' => '99']);
        $this->assertDatabaseCount('ve', 0);
        $this->assertDatabaseCount('thanh_toan', 0);
        $this->assertSame('Pending', $a->fresh()->status);
        $this->assertSame('Pending', $this->booking->fresh()->trang_thai);
    }
}
