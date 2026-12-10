<?php

namespace Tests\Feature;

use App\Models\DatVe;
use App\Models\DiemDonTra;
use App\Models\Ghe;
use App\Models\LichChay;
use App\Models\LienHe;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\VnpayAttempt;
use App\Models\VnpayRefund;
use App\Models\Xe;
use App\Services\DatVeService;
use App\Services\HoldService;
use App\Services\OperationsService;
use App\Services\VnpayGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $user;

    private NguoiDung $admin;

    private LichChay $trip;

    private Ghe $seat;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vnpay.allow_simulation' => true, 'vnpay.tmn_code' => 'TESTCODE', 'vnpay.hash_secret' => 'test-secret-only']);
        $this->user = NguoiDung::create(['ho_ten' => 'Khách A', 'email' => 'ops@test.local', 'password' => 'Password123', 'phone' => '0901234567']);
        $this->admin = NguoiDung::create(['ho_ten' => 'Admin', 'email' => 'admin-ops@test.local', 'password' => 'Password123', 'role' => 'Admin']);
        $r = Tuyen::create(['diem_di' => 'Hà Nội', 'diem_den' => 'Đà Nẵng', 'is_active' => true, 'thoi_gian_du_kien_ph' => 120]);
        $x = Xe::create(['bien_so' => '51B-00123', 'loai_xe' => 'Limousine', 'so_tang' => 1, 'so_ghe' => 2, 'mau_ghe' => '1-1', 'is_active' => true]);
        $this->seat = Ghe::create(['xe_id' => $x->id, 'so_ghe' => 'A01', 'tang' => 1, 'hang' => 1, 'cot' => 1]);
        Ghe::create(['xe_id' => $x->id, 'so_ghe' => 'A02', 'tang' => 1, 'hang' => 1, 'cot' => 2]);
        $start = now()->addDay()->startOfHour();
        $this->trip = LichChay::create(['tuyen_id' => $r->id, 'xe_id' => $x->id, 'ngay_khoi_hanh' => $start->toDateString(), 'gio_khoi_hanh' => $start->format('H:i:s'), 'ket_thuc_at' => $start->copy()->addHours(2), 'gia_ve' => 180000, 'trang_thai' => 'Open']);
    }

    private function book(): DatVe
    {
        return app(DatVeService::class)->book($this->user, ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id]]);
    }

    private function busData(): array
    {
        return ['bien_so' => '51B-99999', 'loai_xe' => 'Giường nằm', 'hang_xe' => 'Thaco', 'so_tang' => 2, 'so_ghe' => 34, 'mau_ghe' => '1-1-1', 'is_active' => 1, 'tien_ich' => 'WiFi, điều hòa'];
    }

    public function test_expiration_releases_seats_and_allows_new_booking_without_scheduler(): void
    {
        $b = $this->book();
        $this->assertEqualsWithDelta(15, now()->diffInMinutes($b->het_han_luc), 0.1);
        $this->travel(16)->minutes();
        $next = $this->book();
        $this->assertNotSame($b->id, $next->id);
        $this->assertSame('Cancelled', $b->fresh()->trang_thai);
        $this->assertSame('Hết thời hạn giữ ghế', $b->fresh()->ly_do_huy);
        $this->assertDatabaseCount('giu_ghe', 1);
    }

    public function test_scheduler_is_idempotent_and_does_not_cancel_paid_booking(): void
    {
        $b = $this->book();
        $paid = app(DatVeService::class)->pay($b->id, $this->user->id, ['provider' => 'Demo']);
        $this->travel(16)->minutes();
        $this->artisan('booking:expire')->assertSuccessful();
        $this->assertSame('Paid', $paid->fresh()->trang_thai);
        $this->assertDatabaseCount('giu_ghe', 1);
        $this->assertSame(0, app(HoldService::class)->releaseAll());
    }

    public function test_expired_hold_blocks_checkout_even_without_scheduler(): void
    {
        $b = $this->book();
        $this->travel(16)->minutes();
        $this->actingAs($this->user)->post('/payment', ['dat_ve_id' => $b->id, 'provider' => 'VNPAY'])->assertSessionHasErrors('payment');
        $this->assertDatabaseCount('vnpay_attempts', 0);
        $this->assertSame('Cancelled', $b->fresh()->trang_thai);
    }

    public function test_late_payment_after_reallocation_is_reviewed_and_never_takes_new_seat(): void
    {
        $b = $this->book();
        $this->actingAs($this->user)->post('/payment', ['dat_ve_id' => $b->id, 'provider' => 'VNPAY'])->assertRedirect();
        $a = VnpayAttempt::first();
        $paid = now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis');
        $this->travel(16)->minutes();
        $next = $this->book();
        $q = ['vnp_TmnCode' => 'TESTCODE', 'vnp_TxnRef' => $a->reference, 'vnp_Amount' => '18000000', 'vnp_ResponseCode' => '00', 'vnp_TransactionStatus' => '00', 'vnp_TransactionNo' => '777777', 'vnp_PayDate' => $paid];
        $q['vnp_SecureHash'] = app(VnpayGateway::class)->sign($q);
        $this->get('/payment/vnpay/ipn?'.http_build_query($q))->assertJsonPath('RspCode', '00');
        $this->assertSame('Review', $a->fresh()->status);
        $this->assertDatabaseCount('ve', 0);
        $this->assertSame($next->id, DB::table('giu_ghe')->value('dat_ve_id'));
    }

    public function test_bus_crud_generates_layout_and_forbids_mutating_used_layout(): void
    {
        $this->actingAs($this->admin)->post('/admin/buses', $this->busData())->assertSessionHasNoErrors()->assertRedirect();
        $bus = Xe::where('bien_so', '51B-99999')->firstOrFail();
        $this->assertSame(34, $bus->ghes()->count());
        $this->assertSame(2, $bus->ghes()->max('tang'));
        $this->assertSame(3, $bus->ghes()->max('cot'));
        $this->put('/admin/buses/'.$this->trip->xe_id, array_merge($this->busData(), ['bien_so' => $this->trip->xe->bien_so]))->assertSessionHasErrors('operations');
        $this->assertSame(2, $this->trip->xe->fresh()->so_ghe);
    }

    public function test_trip_overlap_checks_overnight_and_turnaround(): void
    {
        $this->actingAs($this->admin);
        $start = $this->trip->khoi_hanh_at;
        $d = ['tuyen_id' => $this->trip->tuyen_id, 'xe_id' => $this->trip->xe_id, 'ngay_khoi_hanh' => $start->toDateString(), 'gio_khoi_hanh' => $start->copy()->addHour()->format('H:i'), 'gia_ve' => 100000, 'trang_thai' => 'Open'];
        $this->post('/lichchay', $d)->assertSessionHasErrors('nghiep_vu');
        $new = $start->copy()->addHours(2)->addMinutes(30);
        $d['ngay_khoi_hanh'] = $new->toDateString();
        $d['gio_khoi_hanh'] = $new->format('H:i');
        $this->post('/lichchay', $d)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('lich_chay', 2);
        $night = $start->copy()->setTime(23, 0);
        $this->trip->update(['ngay_khoi_hanh' => $night->toDateString(), 'gio_khoi_hanh' => '23:00', 'ket_thuc_at' => $night->copy()->addHours(3)]);
        $midnight = $night->copy()->addHours(2);
        $d['ngay_khoi_hanh'] = $midnight->toDateString();
        $d['gio_khoi_hanh'] = $midnight->format('H:i');
        $this->post('/lichchay', $d)->assertSessionHasErrors('nghiep_vu');
    }

    private function stops(): array
    {
        $from = DiemDonTra::create(['tuyen_id' => $this->trip->tuyen_id, 'ten' => 'Bến A', 'dia_chi' => 'Số 1 đường A', 'thu_tu' => 1, 'so_phut' => 0, 'cho_don' => true, 'cho_tra' => false]);
        $to = DiemDonTra::create(['tuyen_id' => $this->trip->tuyen_id, 'ten' => 'Bến B', 'dia_chi' => 'Số 2 đường B', 'thu_tu' => 2, 'so_phut' => 120, 'cho_don' => false, 'cho_tra' => true]);

        return [$from, $to];
    }

    public function test_pickup_and_passengers_are_saved_as_snapshots(): void
    {
        [$from,$to] = $this->stops();
        $this->actingAs($this->user)->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id], 'diem_don_id' => $from->id, 'diem_tra_id' => $to->id, 'passengers' => [$this->seat->id => ['name' => 'Người đi hộ', 'phone' => '0908888888', 'note' => 'Có hành lý']]])->assertSessionHasNoErrors()->assertRedirect();
        $b = DatVe::first();
        $from->update(['dia_chi' => 'Địa chỉ mới']);
        $this->assertStringContainsString('Số 1 đường A', $b->diem_don_text);
        $this->assertSame('Người đi hộ', $b->chiTiets->first()->ten_hanh_khach);
        $this->get('/payment?datVeId='.$b->id)->assertOk()->assertSee('Người đi hộ')->assertSee('Số 1 đường A');
    }

    public function test_invalid_stop_selection_rolls_back_booking_and_reservation(): void
    {
        [$from,$to] = $this->stops();
        $this->actingAs($this->user)->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id], 'diem_don_id' => $to->id, 'diem_tra_id' => $from->id])->assertSessionHasErrors('booking');
        $this->assertDatabaseCount('dat_ve', 0);
        $this->assertDatabaseCount('giu_ghe', 0);
    }

    public function test_filters_and_remaining_seat_count(): void
    {
        $b = $this->book();
        $this->get('/?bus_type=Limousine&max_price=200000')->assertOk()->assertSee('Còn 1 ghế');
        $this->get('/?max_price=100000')->assertOk()->assertSee('Không tìm thấy chuyến xe');
        $this->travel(16)->minutes();
        $this->get('/')->assertOk()->assertSee('Còn 2 ghế');
    }

    public function test_ticket_print_is_owner_only_and_cancelled_ticket_is_invalid(): void
    {
        $b = $this->book();
        app(DatVeService::class)->pay($b->id, $this->user->id, ['provider' => 'Demo']);
        $this->actingAs($this->user)->get('/tickets/'.$b->id.'/print')->assertOk()->assertSee('data-ticket-qr', false)->assertSee('In / Lưu PDF');
        $this->actingAs($this->admin)->get('/tickets/'.$b->id.'/print')->assertForbidden();
        app(DatVeService::class)->cancel($b->id, $this->user->id);
        $this->actingAs($this->user)->get('/tickets/'.$b->id.'/print')->assertNotFound();
    }

    public function test_boarding_is_scoped_to_trip_and_cannot_be_repeated_or_cancelled_afterwards(): void
    {
        $b = $this->book();
        app(DatVeService::class)->pay($b->id, $this->user->id, ['provider' => 'Demo']);
        $code = $b->fresh()->ve->ma_ve;
        $this->travelTo($this->trip->khoi_hanh_at->copy()->subHour());
        $this->user->update(['role' => 'Staff']);
        $this->actingAs($this->user->fresh())->post('/operations/trips/'.$this->trip->id.'/board', ['ma_ve' => $code])->assertSessionHasNoErrors();
        $this->assertNotNull($b->fresh()->ve->da_soat_luc);
        $this->post('/operations/trips/'.$this->trip->id.'/board', ['ma_ve' => $code])->assertSessionHasErrors('operations');
        $this->actingAs($this->user)->post('/tickets/'.$b->id.'/cancel')->assertSessionHasErrors('dat_ve');
        $this->assertSame('Paid', $b->fresh()->trang_thai);
    }

    public function test_staff_can_board_but_customer_cannot_access_operations(): void
    {
        $b = $this->book();
        $this->actingAs($this->user)->get('/operations/trips/'.$this->trip->id.'/passengers')->assertForbidden();
        $this->get('/admin/buses')->assertForbidden();
        $this->get('/admin/contacts')->assertForbidden();
        $this->user->update(['role' => 'Staff']);
        $this->actingAs($this->user->fresh())->get('/operations/trips/'.$this->trip->id.'/passengers')->assertOk();
        $this->get('/admin/buses')->assertForbidden();
    }

    public function test_contacts_and_all_admin_pages_render(): void
    {
        $c = LienHe::create(['loai' => 'Partner', 'ho_ten' => 'Đối tác', 'email' => 'partner@test.local', 'noi_dung' => 'Đề nghị hợp tác']);
        $this->actingAs($this->admin)->put('/admin/contacts/'.$c->id, ['trang_thai_xu_ly' => 'Done', 'ghi_chu' => 'Đã gọi điện'])->assertSessionHasNoErrors();
        $this->assertSame($this->admin->id, $c->fresh()->nguoi_xu_ly_id);
        foreach (['/admin/buses', '/admin/buses/create', '/admin/buses/'.$this->trip->xe_id.'/edit', '/admin/points', '/admin/points/create', '/admin/contacts', '/admin/reports'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_report_includes_review_money_and_exports_safe_csv(): void
    {
        $b = $this->book();
        VnpayAttempt::create(['dat_ve_id' => $b->id, 'reference' => 'VXREPORT', 'amount' => 180000, 'status' => 'Review', 'paid_at' => now(), 'expires_at' => now(), 'transaction_no' => '554433']);
        $this->actingAs($this->admin)->get('/admin/reports')->assertOk()->assertSee('180.000đ');
        $this->get('/admin/reports?export=csv')->assertOk()->assertDownload('Bao_cao_ve_xe.csv');
        $this->get('/admin/reports?from=2025-01-01&to=2026-10-23')->assertSessionHasErrors('report');
    }

    public function test_upgrade_preserves_paid_ticket_and_pending_refund_and_bounds_old_hold(): void
    {
        $paid = $this->book();
        app(DatVeService::class)->pay($paid->id, $this->user->id, ['provider' => 'Demo']);
        $ticketCode = $paid->fresh()->ve->ma_ve;
        $attempt = VnpayAttempt::create(['dat_ve_id' => $paid->id, 'reference' => 'VXLEGACYREFUND', 'amount' => 180000, 'status' => 'Review', 'paid_at' => now(), 'transaction_no' => '123909', 'expires_at' => now()]);
        $refund = VnpayRefund::create(['vnpay_attempt_id' => $attempt->id, 'created_by' => $this->admin->id, 'request_id' => bin2hex(random_bytes(16)), 'status' => 'Processing', 'amount' => 180000, 'reason' => 'Hoan tien', 'request_date' => now()->format('YmdHis')]);
        $legacy = DatVe::create(['nguoi_dung_id' => $this->user->id, 'lich_chay_id' => $this->trip->id, 'trang_thai' => 'Pending', 'tong_tien' => 180000, 'created_at' => now()->subHour()]);
        DB::table('dat_ve')->where('id', $legacy->id)->update(['created_at' => now()->subHour()]);
        $migration = require database_path('migrations/2026_10_23_000006_add_bus_operations.php');
        // RefreshDatabase wraps this test in a transaction; defer checks during SQLite table rebuilds.
        DB::statement('PRAGMA defer_foreign_keys = ON');
        $migration->down();
        $migration->up();
        $this->assertEmpty(DB::select('PRAGMA foreign_key_check'));
        $this->assertSame($ticketCode, $paid->fresh()->ve->ma_ve);
        $this->assertSame('Paid', $paid->fresh()->trang_thai);
        $this->assertSame('Processing', $refund->fresh()->status);
        $this->assertTrue($legacy->fresh()->het_han_luc->isPast());
        app(HoldService::class)->releaseAll();
        $this->assertSame('Cancelled', $legacy->fresh()->trang_thai);
        $this->assertSame('Paid', $paid->fresh()->trang_thai);
        $this->assertSame($paid->id, DB::table('giu_ghe')->value('dat_ve_id'));
    }

    public function test_admin_can_monitor_boarding_but_cannot_confirm_it(): void
    {
        $b = $this->book();
        app(DatVeService::class)->pay($b->id, $this->user->id, ['provider' => 'Demo']);
        $this->travelTo($this->trip->khoi_hanh_at->copy()->subHour());
        $this->actingAs($this->admin)->get('/operations/trips/'.$this->trip->id.'/passengers')
            ->assertOk()->assertSee('Danh sách hành khách')->assertDontSee('id="boarding-code"', false)->assertDontSee('js/boarding.js', false);
        $this->post('/operations/trips/'.$this->trip->id.'/board', ['ma_ve' => $b->fresh()->ve->ma_ve])->assertForbidden();
        $this->assertNull($b->fresh()->ve->da_soat_luc);
        $this->assertNull($b->fresh()->ve->nguoi_soat_id);
    }

    public function test_boarding_service_rejects_non_staff_even_without_http_middleware(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Chỉ nhân viên được xác nhận lên xe.');
        app(OperationsService::class)->board($this->trip->id, 'UNKNOWN', $this->admin->id);
    }

    public function test_staff_boarding_records_actor_and_admin_sees_the_audit(): void
    {
        $b = $this->book();
        app(DatVeService::class)->pay($b->id, $this->user->id, ['provider' => 'Demo']);
        $staff = NguoiDung::create(['ho_ten' => 'Nhân viên soát vé A', 'email' => 'boarding-staff@test.local', 'password' => 'Password123', 'role' => 'Staff']);
        $this->travelTo($this->trip->khoi_hanh_at->copy()->subHour());
        $this->actingAs($staff)->get('/operations/trips/'.$this->trip->id.'/passengers')->assertOk()->assertSee('id="boarding-code"', false);
        $this->post('/operations/trips/'.$this->trip->id.'/board', ['ma_ve' => $b->fresh()->ve->ma_ve])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($staff->id, $b->fresh()->ve->nguoi_soat_id);
        $this->actingAs($this->admin)->get('/operations/trips/'.$this->trip->id.'/passengers')
            ->assertOk()->assertSee('Nhân viên soát vé A')->assertSee('Đã lên xe')
            ->assertViewHas('boardedPassengers', 1)->assertViewHas('waitingPassengers', 0);
    }

    public function test_trip_list_defaults_to_today_and_empty_dates_show_history(): void
    {
        $todayTrip = $this->trip->replicate();
        $todayTrip->ngay_khoi_hanh = today()->toDateString();
        $todayTrip->save();
        $this->actingAs($this->admin)->get('/lichchay')->assertOk()
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$todayTrip->id])
            ->assertViewHas('filters', fn ($f) => $f['date_from'] === today()->toDateString() && $f['date_to'] === today()->toDateString());
        $this->get('/lichchay?date_from=&date_to=')->assertOk()->assertViewHas('items', fn ($items) => $items->total() === 2);
    }

    public function test_trip_filters_distinguish_same_route_on_different_days_and_hours(): void
    {
        foreach (['06:00:00', '18:00:00'] as $time) {
            $copy = $this->trip->replicate();
            $copy->gio_khoi_hanh = $time;
            $copy->trang_thai = 'Closed';
            $copy->save();
        }
        $day = $this->trip->ngay_khoi_hanh->toDateString();
        $f = ['date_from' => $day, 'date_to' => $day, 'route_id' => $this->trip->tuyen_id, 'bus_id' => $this->trip->xe_id, 'status' => 'Closed', 'time_from' => '17:00', 'time_to' => '19:00'];
        $this->actingAs($this->admin)->get('/lichchay?'.http_build_query($f))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->gio_khoi_hanh === '18:00:00');
        $this->get('/lichchay?'.http_build_query(['date_from' => '', 'date_to' => '', 'q' => '#'.$this->trip->id]))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$this->trip->id]);
    }

    public function test_trip_filters_validate_bad_ranges_and_unknown_options(): void
    {
        $this->actingAs($this->admin)->get('/lichchay?date_from=2026-10-30&date_to=2026-10-01')->assertSessionHasErrors('date_to');
        $this->get('/lichchay?time_from=18:00&time_to=06:00')->assertSessionHasErrors('time_to');
        $this->get('/lichchay?date_from=not-a-date&status=Unknown&route_id=999999')->assertSessionHasErrors(['date_from', 'status', 'route_id']);
    }

    public function test_filters_survive_pagination_manifest_and_return_including_all_dates(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $copy = $this->trip->replicate();
            $copy->ngay_khoi_hanh = $this->trip->ngay_khoi_hanh->copy()->addDays($i);
            $copy->save();
        }
        $this->trip->tuyen->update(['is_active' => false]);
        $f = ['date_from' => '', 'date_to' => '', 'route_id' => $this->trip->tuyen_id];
        $response = $this->actingAs($this->admin)->get('/lichchay?'.http_build_query($f));
        $response->assertOk()->assertSee('(Ngừng hoạt động)')->assertViewHas('items', function ($items) {
            parse_str(parse_url($items->url(2), PHP_URL_QUERY), $params);

            return $items->total() === 12 && $params['date_from'] === '' && $params['date_to'] === '' && $params['page'] === '2';
        });
        $f['page'] = 2;
        $response = $this->get('/lichchay?'.http_build_query($f))->assertOk();
        $trip = $response->viewData('items')->first();
        $url = route('operations.manifest', ['id' => $trip->id, ...$f]);
        $response->assertSee($url);
        $this->get($url)->assertOk()->assertSee(route('lichchay.index', $f));
    }
}
