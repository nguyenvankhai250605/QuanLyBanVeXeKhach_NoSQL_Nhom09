<?php

namespace Tests\Feature;

use App\Models\LichChay;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\Xe;
use App\Repositories\TuyenRepository;
use App\Services\ChuyenXeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteOptionsTest extends TestCase
{
    use RefreshDatabase;

    private NguoiDung $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = NguoiDung::create(['ho_ten' => 'Admin', 'email' => 'admin@routes.local', 'password' => 'Password123', 'role' => 'Admin', 'is_active' => true]);
    }

    private function routeData(array $extra = []): array
    {
        return array_merge(['diem_di' => 'Tây Ninh', 'diem_den' => 'Đà Lạt', 'khoang_cach_km' => 380, 'thoi_gian_du_kien_ph' => 480, 'is_active' => 1, 'create_reverse' => 1], $extra);
    }

    public function test_create_route_also_creates_reverse_but_no_trip(): void
    {
        $this->actingAs($this->admin)->get('/tuyen/create')->assertOk()->assertSee('Tạo thêm tuyến chiều ngược lại');
        $this->post('/tuyen', $this->routeData())->assertRedirect(route('tuyen.index'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tuyen', ['diem_di' => 'Tây Ninh', 'diem_den' => 'Đà Lạt', 'khoang_cach_km' => 380]);
        $this->assertDatabaseHas('tuyen', ['diem_di' => 'Đà Lạt', 'diem_den' => 'Tây Ninh', 'thoi_gian_du_kien_ph' => 480, 'is_active' => 1]);
        $this->assertDatabaseCount('tuyen', 2);
        $this->assertDatabaseCount('lich_chay', 0);
    }

    public function test_unchecked_option_only_creates_outbound_route(): void
    {
        $this->actingAs($this->admin)->post('/tuyen', $this->routeData(['create_reverse' => 0]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tuyen', 1);
        $this->assertDatabaseMissing('tuyen', ['diem_di' => 'Đà Lạt', 'diem_den' => 'Tây Ninh']);
    }

    public function test_existing_reverse_keeps_all_existing_values_and_inactive_state(): void
    {
        $reverse = Tuyen::create(['diem_di' => 'Đà Lạt', 'diem_den' => 'Tây Ninh', 'khoang_cach_km' => 420, 'thoi_gian_du_kien_ph' => 540, 'is_active' => false]);
        $this->actingAs($this->admin)->post('/tuyen', $this->routeData())->assertSessionHasNoErrors()->assertSessionHas('success', fn ($message) => str_contains($message, 'đã tồn tại'));
        $this->assertDatabaseCount('tuyen', 2);
        $this->assertDatabaseHas('tuyen', ['id' => $reverse->id, 'khoang_cach_km' => 420, 'thoi_gian_du_kien_ph' => 540, 'is_active' => false]);
    }

    public function test_duplicate_and_same_endpoints_are_rejected(): void
    {
        $this->actingAs($this->admin)->post('/tuyen', $this->routeData())->assertSessionHasNoErrors();
        $this->post('/tuyen', $this->routeData())->assertSessionHasErrors();
        $this->post('/tuyen', $this->routeData(['diem_di' => '  TÂY NINH  ', 'diem_den' => 'tây ninh']))->assertSessionHasErrors();
        $this->assertDatabaseCount('tuyen', 2);
    }

    public function test_reverse_creation_failure_rolls_back_outbound_route(): void
    {
        $this->partialMock(TuyenRepository::class, function ($mock) {
            $mock->shouldReceive('ensureReverse')->once()->andThrow(new \RuntimeException('Test reverse failure'));
        });
        try {
            app(ChuyenXeService::class)->saveRoute($this->routeData());
            $this->fail('Expected reverse failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Test reverse failure', $exception->getMessage());
        }
        $this->assertDatabaseCount('tuyen', 0);
    }

    public function test_editing_a_route_does_not_edit_its_reverse(): void
    {
        app(ChuyenXeService::class)->saveRoute($this->routeData());
        $forward = Tuyen::where('diem_di', 'Tây Ninh')->firstOrFail();
        $data = $this->routeData(['diem_den' => 'Huế', 'is_active' => 0]);
        unset($data['create_reverse']);
        $this->actingAs($this->admin)->put('/tuyen/'.$forward->id, $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tuyen', ['diem_di' => 'Đà Lạt', 'diem_den' => 'Tây Ninh', 'is_active' => 1]);
        $this->assertDatabaseMissing('tuyen', ['diem_di' => 'Huế', 'diem_den' => 'Tây Ninh']);
    }

    public function test_active_routes_supply_dependent_options_even_without_timetables(): void
    {
        app(ChuyenXeService::class)->saveRoute($this->routeData());
        Tuyen::create(['diem_di' => 'Tây Ninh', 'diem_den' => 'Huế', 'is_active' => false]);
        Tuyen::create(['diem_di' => 'Hà Nội', 'diem_den' => 'Hải Phòng', 'is_active' => true]);
        $this->get('/')->assertOk()->assertSee('<select id="from"', false)->assertSee('<select id="to"', false)->assertViewHas('destinationMap', fn ($map) => $map['Tây Ninh'] === ['Đà Lạt'] && $map['Đà Lạt'] === ['Tây Ninh']);
        $this->get('/?from='.urlencode('Tây Ninh'))->assertOk()->assertViewHas('destinationOptions', ['Đà Lạt']);
        $this->get('/?from='.urlencode('Tây Ninh').'&to='.urlencode('Đà Lạt').'&date='.today()->addDay()->format('Y-m-d'))->assertOk()->assertSee('Chưa có chuyến vào ngày này');
        $this->assertDatabaseCount('lich_chay', 0);
    }

    public function test_search_requires_exact_locations_not_partial_matches(): void
    {
        $route = Tuyen::create(['diem_di' => 'Tây Ninh', 'diem_den' => 'Đà Lạt', 'is_active' => true]);
        $bus = Xe::create(['bien_so' => '70B-12345', 'loai_xe' => 'Giường', 'so_ghe' => 40, 'so_tang' => 2, 'is_active' => true]);
        LichChay::create(['tuyen_id' => $route->id, 'xe_id' => $bus->id, 'ngay_khoi_hanh' => today()->addDay(), 'gio_khoi_hanh' => '07:00', 'gia_ve' => 250000, 'trang_thai' => 'Open']);
        $this->get('/?from='.urlencode('Tây'))->assertOk()->assertViewHas('trips', fn ($trips) => $trips->total() === 0);
        $this->get('/?from='.urlencode('Tây Ninh').'&to='.urlencode('Đà Lạt'))->assertOk()->assertViewHas('trips',fn ($trips) => $trips->total() === 1);
    }
}
