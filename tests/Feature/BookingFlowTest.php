<?php

namespace Tests\Feature;

use App\Models\DatVe;
use App\Models\Ghe;
use App\Models\LichChay;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\Ve;
use App\Models\Xe;
use App\Services\DatVeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $customer;

    private NguoiDung $other;

    private LichChay $trip;

    private Ghe $seat;

    protected function setUp(): void
    {
        parent::setUp();
        config(['vnpay.allow_simulation' => true]);
        $this->customer = NguoiDung::create(['ho_ten' => 'Khách một', 'email' => 'one@test.local', 'password' => 'Password123', 'role' => 'Guest', 'is_active' => true]);
        $this->other = NguoiDung::create(['ho_ten' => 'Khách hai', 'email' => 'two@test.local', 'password' => 'Password123', 'role' => 'Guest', 'is_active' => true]);
        $route = Tuyen::create(['diem_di' => 'TP.Hồ Chí Minh', 'diem_den' => 'Cần Thơ', 'is_active' => true]);
        $bus = Xe::create(['bien_so' => '51B-12345', 'loai_xe' => 'Giường', 'so_tang' => 2, 'so_ghe' => 2, 'is_active' => true]);
        $this->seat = Ghe::create(['xe_id' => $bus->id, 'so_ghe' => 'A01', 'tang' => 1]);
        Ghe::create(['xe_id' => $bus->id, 'so_ghe' => 'B01', 'tang' => 2]);
        $this->trip = LichChay::create(['tuyen_id' => $route->id, 'xe_id' => $bus->id, 'ngay_khoi_hanh' => today()->addDay(), 'gio_khoi_hanh' => '08:00', 'gia_ve' => 180000, 'trang_thai' => 'Open']);
    }

    private function booking(): DatVe
    {
        return app(DatVeService::class)->book($this->customer, ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id]]);
    }

    public function test_public_pages_and_trip_filters(): void
    {
        $this->get('/')->assertOk()->assertSee('TP.Hồ Chí Minh');
        $this->get('/?from=KhôngCó')->assertOk()->assertSee('Không tìm thấy chuyến xe');
        $this->get('/detail/'.$this->trip->id)->assertOk()->assertSee('A01')->assertSee('Tầng 2');
        foreach (['/news', '/contact', '/partner', '/account/login', '/account/register'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_register_does_not_accept_elevated_role_and_login_works(): void
    {
        $this->post('/account/register', ['ho_ten' => 'Người mới', 'email' => 'NEW@test.local', 'password' => 'Password123', 'password_confirmation' => 'Password123', 'role' => 'Admin'])->assertRedirect(route('recovery.show'));
        $this->assertDatabaseHas('nguoi_dung', ['email' => 'new@test.local', 'role' => 'Guest']);
        $this->post('/account/login', ['email' => 'new@test.local', 'password' => 'Password123'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_booking_payment_ticket_and_cancel_flow(): void
    {
        $this->actingAs($this->customer)->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id], 'tong_tien' => 1])->assertRedirect();
        $b = DatVe::firstOrFail();
        $this->assertEquals(180000, $b->tong_tien);
        $this->get('/payment?datVeId='.$b->id)->assertOk();
        $this->post('/payment', ['dat_ve_id' => $b->id, 'provider' => 'Momo'])->assertRedirect();
        $this->post('/payment', ['dat_ve_id' => $b->id, 'provider' => 'Momo'])->assertRedirect();
        $this->assertDatabaseCount('thanh_toan', 1);
        $this->assertDatabaseCount('ve', 1);
        $this->get('/payment/success?datVeId='.$b->id)->assertOk()->assertSee(Ve::first()->ma_ve);
        $this->get('/tickets')->assertOk()->assertSee('Đã thanh toán');
        $this->post('/tickets/'.$b->id.'/cancel')->assertRedirect();
        $this->assertDatabaseHas('dat_ve', ['id' => $b->id, 'trang_thai' => 'Cancelled']);
        $this->assertDatabaseCount('giu_ghe', 0);
        $this->assertDatabaseHas('thanh_toan', ['dat_ve_id' => $b->id, 'trang_thai' => 'Refunded']);
    }

    public function test_second_customer_cannot_book_reserved_seat(): void
    {
        $this->booking();
        $this->actingAs($this->other)->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id]])->assertSessionHasErrors();
        $this->assertDatabaseCount('dat_ve', 1);
        $this->assertDatabaseCount('ct_dat_ve', 1);
    }

    public function test_cancel_releases_seat_for_another_customer(): void
    {
        $b = $this->booking();
        app(DatVeService::class)->cancel($b->id, $this->customer->id);
        $this->actingAs($this->other)->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('giu_ghe', 1);
    }

    public function test_cross_user_access_is_forbidden(): void
    {
        $b = $this->booking();
        $this->actingAs($this->other);
        $this->get('/payment?datVeId='.$b->id)->assertForbidden();
        $this->post('/payment', ['dat_ve_id' => $b->id, 'provider' => 'Momo'])->assertForbidden();
        $this->post('/tickets/'.$b->id.'/cancel')->assertForbidden();
    }

    public function test_guest_and_customer_cannot_access_management(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs($this->customer)->get('/admin')->assertForbidden();
        $this->get('/lichchay')->assertForbidden();
        $this->get('/tuyen')->assertForbidden();
    }

    public function test_locked_user_is_logged_out_and_cannot_login(): void
    {
        $this->customer->update(['is_active' => false]);
        $this->post('/account/login', ['email' => $this->customer->email, 'password' => 'Password123'])->assertSessionHasErrors();
        $this->assertGuest();
        $this->actingAs($this->customer)->get('/tickets')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_bus_seat_and_past_trip_are_rejected(): void
    {
        $x = Xe::create(['bien_so' => '99B-99999', 'loai_xe' => 'Ghế', 'so_tang' => 1, 'so_ghe' => 1]);
        $s = Ghe::create(['xe_id' => $x->id, 'so_ghe' => 'A01', 'tang' => 1]);
        $this->actingAs($this->customer)->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$s->id]])->assertSessionHasErrors();
        $this->trip->update(['ngay_khoi_hanh' => today()->subDay()]);
        $this->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id]])->assertSessionHasErrors();
        $this->assertDatabaseCount('dat_ve', 0);
    }

    public function test_duplicate_seat_input_and_empty_seats_are_rejected(): void
    {
        $this->actingAs($this->customer)->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => []])->assertSessionHasErrors();
        $this->post('/book', ['lich_chay_id' => $this->trip->id, 'ghe_ids' => [$this->seat->id, $this->seat->id]])->assertSessionHasErrors();
    }

    public function test_cancelled_booking_cannot_be_paid(): void
    {
        $b = $this->booking();
        app(DatVeService::class)->cancel($b->id, $this->customer->id);
        $this->actingAs($this->customer)->post('/payment', ['dat_ve_id' => $b->id, 'provider' => 'VNPAY'])->assertSessionHasErrors();
        $this->assertDatabaseCount('thanh_toan', 0);
    }

    public function test_seat_api_reflects_booking_and_cancel(): void
    {
        $this->get('/detail/'.$this->trip->id.'/seats')->assertJson(['booked' => []]);
        $b = $this->booking();
        $this->get('/detail/'.$this->trip->id.'/seats')->assertJson(['booked' => [$this->seat->id]]);
        app(DatVeService::class)->cancel($b->id, $this->customer->id);
        $this->get('/detail/'.$this->trip->id.'/seats')->assertJson(['booked' => []]);
    }

    public function test_management_pages_crud_and_protected_self_actions(): void
    {
        $admin = NguoiDung::create(['ho_ten' => 'Admin', 'email' => 'admin@test.local', 'password' => 'Password123', 'role' => 'Admin']);
        $this->actingAs($admin);
        foreach (['/admin', '/admin/users', '/tuyen', '/tuyen/create', '/lichchay', '/lichchay/create', '/account/profile', '/tuyen/'.$this->trip->tuyen_id.'/edit', '/lichchay/'.$this->trip->id.'/edit'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->post('/tuyen', ['diem_di' => 'Đà Nẵng', 'diem_den' => 'Huế', 'is_active' => 1])->assertRedirect(route('tuyen.index'));
        $route = Tuyen::where('diem_di', 'Đà Nẵng')->firstOrFail();
        $this->put('/tuyen/'.$route->id, ['diem_di' => 'Đà Nẵng', 'diem_den' => 'Quảng Trị', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->delete('/tuyen/'.$route->id)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('tuyen', ['id' => $route->id]);
        $this->post('/admin/users/'.$admin->id.'/toggle')->assertSessionHasErrors();
        $this->post('/admin/users/'.$admin->id.'/role', ['role' => 'Guest'])->assertSessionHasErrors();
    }

    public function test_staff_can_manage_trips_but_not_users(): void
    {
        $this->customer->update(['role' => 'Staff']);
        $this->actingAs($this->customer);
        $this->get('/lichchay')->assertOk();
        $this->get('/tuyen')->assertOk();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_trip_with_booking_cannot_be_edited_or_deleted(): void
    {
        $this->booking();
        $this->other->update(['role' => 'Admin']);
        $this->actingAs($this->other);
        $this->put('/lichchay/'.$this->trip->id, ['tuyen_id' => $this->trip->tuyen_id, 'xe_id' => $this->trip->xe_id, 'ngay_khoi_hanh' => today()->addDay()->format('Y-m-d'), 'gio_khoi_hanh' => '09:00', 'gia_ve' => 200000, 'trang_thai' => 'Open'])->assertSessionHasErrors();
        $this->delete('/lichchay/'.$this->trip->id)->assertSessionHasErrors();
    }

    public function test_profile_unique_email_and_contact_persistence(): void
    {
        $this->actingAs($this->customer)->put('/account/profile', ['ho_ten' => 'Đổi tên', 'email' => $this->other->email])->assertSessionHasErrors();
        $this->put('/account/profile', ['ho_ten' => 'Đổi tên', 'email' => 'changed@test.local'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('nguoi_dung', ['id' => $this->customer->id, 'ho_ten' => 'Đổi tên']);
        $this->post('/contact', ['ho_ten' => 'Liên hệ', 'email' => 'contact@test.local', 'noi_dung' => 'Tôi cần tư vấn về chuyến xe.'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('lien_he', ['loai' => 'Contact']);
    }

    public function test_login_session_restores_user_on_next_request(): void
    {
        $this->post('/account/login', ['email' => $this->customer->email, 'password' => 'Password123'])->assertRedirect('/');
        Auth::forgetGuards();
        $this->get('/')->assertOk()->assertSee($this->customer->ho_ten);
        $this->get('/account/profile')->assertOk();
        $this->post('/account/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_redirects_each_role_and_preserves_intended_booking_page(): void
    {
        foreach (['Admin' => '/admin', 'Staff' => '/lichchay', 'Guest' => '/'] as $role => $destination) {
            $this->customer->update(['role' => $role]);
            $this->post('/account/login', ['email' => $this->customer->email, 'password' => 'Password123'])->assertRedirect($destination);
            $this->post('/account/logout');
        }
        $this->get('/tickets')->assertRedirect(route('login'));
        $this->post('/account/login', ['email' => $this->customer->email, 'password' => 'Password123'])->assertRedirect('/tickets');
    }

    public function test_ticket_filters_separate_payment_from_issue_and_hide_cancelled_code(): void
    {
        $records = [];
        foreach (['Pending', 'Paid', 'Paid', 'Cancelled'] as $index => $status) {
            $b = DatVe::create(['nguoi_dung_id' => $this->customer->id, 'lich_chay_id' => $this->trip->id, 'tong_tien' => 180000, 'trang_thai' => $status]);
            $b->chiTiets()->create(['ghe_id' => $this->seat->id, 'don_gia' => 180000]);
            $records[] = $b;
        }
        Ve::create(['dat_ve_id' => $records[2]->id, 'ma_ve' => 'ACTIVE-TICKET-CODE']);
        Ve::create(['dat_ve_id' => $records[3]->id, 'ma_ve' => 'CANCELLED-TICKET-CODE']);
        DatVe::create(['nguoi_dung_id' => $this->other->id, 'lich_chay_id' => $this->trip->id, 'tong_tien' => 180000, 'trang_thai' => 'Pending']);
        $this->actingAs($this->customer);
        $this->get('/tickets')->assertOk()->assertViewHas('counts', ['all' => 4, 'pending' => 1, 'paid' => 1, 'issued' => 1, 'cancelled' => 1])->assertSee('ACTIVE-TICKET-CODE')->assertDontSee('CANCELLED-TICKET-CODE');
        foreach (['pending' => 0, 'paid' => 1, 'issued' => 2, 'cancelled' => 3] as $status => $index) {
            $this->get('/tickets?status='.$status)->assertOk()->assertViewHas('items', fn ($items) => $items->total() === 1 && $items->first()->id === $records[$index]->id);
        }
        $this->getJson('/tickets?status=invalid')->assertUnprocessable();
    }
}
