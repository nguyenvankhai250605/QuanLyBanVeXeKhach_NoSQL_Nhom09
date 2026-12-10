<?php

namespace Tests\Feature;

use App\Models\LichChay;
use App\Models\NguoiDung;
use App\Models\Tuyen;
use App\Models\Xe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequirementsAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_fresh_migrations_and_seeder_build_demo_data(): void
    {
        $this->seed();
        $this->assertDatabaseCount('nguoi_dung', 3);
        $this->assertDatabaseCount('tuyen', 10);
        $this->assertDatabaseCount('xe', 10);
        $this->assertDatabaseCount('ghe', 311);
        $this->assertDatabaseCount('lich_chay', 140);
        $this->assertDatabaseCount('news', 3);
        $this->get('/')->assertOk();
        $this->actingAs(NguoiDung::where('role', 'Admin')->first())->get('/admin')->assertOk();
        $this->get('/lichchay?date_from=&date_to=')->assertOk()->assertViewHas('items', fn ($items) => $items->total() === 140);
    }

    public function test_admin_full_crud_on_two_related_tables_and_fk_protection(): void
    {
        $admin = NguoiDung::create(['ho_ten' => 'Admin audit', 'email' => 'audit@test.local', 'password' => 'Password123', 'role' => 'Admin']);
        $bus = Xe::create(['bien_so' => '99B-AUDIT', 'loai_xe' => 'Ghế', 'so_tang' => 1, 'so_ghe' => 20, 'is_active' => true]);
        $this->actingAs($admin);
        $this->get('/tuyen/create')->assertOk();
        $routeData = ['diem_di' => 'Điểm audit A', 'diem_den' => 'Điểm audit B', 'is_active' => 1, 'thoi_gian_du_kien_ph' => 60, 'create_reverse' => 0];
        $this->post('/tuyen', $routeData)->assertSessionHasNoErrors()->assertSessionHas('success');
        $route = Tuyen::firstOrFail();
        $this->get('/tuyen?q=audit')->assertOk()->assertSee('Điểm audit A');
        unset($routeData['create_reverse']);
        $routeData['khoang_cach_km'] = 50;
        $this->get('/tuyen/'.$route->id.'/edit')->assertOk();
        $this->put('/tuyen/'.$route->id, $routeData)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(50, $route->fresh()->khoang_cach_km);
        $this->get('/lichchay/create')->assertOk();
        $tripData = ['tuyen_id' => $route->id, 'xe_id' => $bus->id, 'ngay_khoi_hanh' => today()->addDays(45)->toDateString(), 'gio_khoi_hanh' => '10:00', 'gia_ve' => 100000, 'trang_thai' => 'Open'];
        $this->post('/lichchay', $tripData)->assertSessionHasNoErrors()->assertSessionHas('success');
        $trip = LichChay::firstOrFail();
        $this->assertSame($route->id, $trip->tuyen->id);
        $this->assertSame($trip->id, $route->lichChays()->first()->id);
        $this->get('/lichchay?date_from=&date_to=&q=%23'.$trip->id)->assertOk()->assertViewHas('items', fn ($items) => $items->total() === 1);
        $tripData['gia_ve'] = 120000;
        $this->get('/lichchay/'.$trip->id.'/edit')->assertOk();
        $this->put('/lichchay/'.$trip->id, $tripData)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame('120000', $trip->fresh()->gia_ve);
        $this->delete('/tuyen/'.$route->id)->assertSessionHasErrors('nghiep_vu');
        $this->assertDatabaseHas('tuyen', ['id' => $route->id]);
        $this->delete('/lichchay/'.$trip->id)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseMissing('lich_chay', ['id' => $trip->id]);
        $this->delete('/tuyen/'.$route->id)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseMissing('tuyen', ['id' => $route->id]);
    }
}
