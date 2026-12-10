<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\Tuyen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NetworkTest extends TestCase
{
    use RefreshDatabase;

    private array $routeIds;
    private string $version = '';

    protected function setUp(): void
    {
        parent::setUp();
        config(['nosql.enabled' => false]);
        $this->routeIds = [
            Tuyen::create(['diem_di'=>'A','diem_den'=>'B','is_active'=>true])->id,
            Tuyen::create(['diem_di'=>'B','diem_den'=>'C','is_active'=>true])->id,
            Tuyen::create(['diem_di'=>'A','diem_den'=>'C','is_active'=>true])->id,
        ];
        config(['nosql.enabled'=>true,'nosql.url'=>'http://nosql.test','nosql.token'=>'secret']);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (str_contains($request->url(), '/network/status')) return Http::response(['version'=>$this->version,'routes'=>3,'places'=>3,'connections'=>3]);
            if (str_contains($request->url(), '/network/sync')) {
                $this->version = $request['version'];
                return Http::response(['version'=>$this->version, 'routes'=>count($request['routes'])]);
            }
            if (str_contains($request->url(), '/network/paths')) return Http::response(['version'=>$this->version,'items'=>[
                ['routeIds'=>[$this->routeIds[2]]], ['routeIds'=>[$this->routeIds[0],$this->routeIds[1]]]
            ]]);
            if (str_contains($request->url(), '/network/overview')) return Http::response(['version'=>$this->version,'places'=>[],'connections'=>[]]);
            if (str_contains($request->url(), '/events') || str_contains($request->url(), '/cache-invalidate')) return Http::response(['ok'=>true]);
            throw new \RuntimeException('Unexpected external request');
        });
    }

    private function user(string $role): NguoiDung
    {
        return NguoiDung::create(['ho_ten'=>'Người thử','email'=>strtolower($role).'@test.local','password'=>'Password123','role'=>$role,'is_active'=>true]);
    }

    public function test_direct_and_one_transfer_results_link_to_existing_booking_flow(): void
    {
        $this->get('/journey-suggestions?from=A&to=C&date='.today()->toDateString())
            ->assertOk()->assertSee('Đi thẳng')->assertSee('Chuyển xe 1 lần')
            ->assertSee('Chặng 1: A')->assertSee('Xem lịch chạy chặng 2')
            ->assertSee('chưa xác nhận còn ghế');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/network/sync') && count($r['routes'])===3 && $r->hasHeader('X-NoSQL-Token', 'secret'));
    }

    public function test_direct_filter_does_not_display_transfer_paths(): void
    {
        $this->get('/journey-suggestions?from=A&to=C&transfers=0')->assertOk()
            ->assertSee('1 hành trình phù hợp')->assertDontSee('Xem lịch chạy chặng 2');
    }

    public function test_invalid_or_same_locations_do_not_query_graph(): void
    {
        $this->get('/journey-suggestions?from=A&to=A')->assertSessionHasErrors('journey');
        $this->get('/journey-suggestions?from=A&to=Unknown')->assertSessionHasErrors('journey');
        Http::assertNothingSent();
    }

    public function test_stale_path_is_checked_against_sql(): void
    {
        config(['nosql.enabled'=>false]);
        Tuyen::findOrFail($this->routeIds[1])->update(['is_active'=>false]);
        config(['nosql.enabled'=>true]);
        $this->get('/journey-suggestions?from=A&to=C')->assertOk()
            ->assertSee('1 hành trình phù hợp')->assertDontSee('Xem lịch chạy chặng 2');
    }

    public function test_unchanged_routes_do_not_rewrite_graph_on_every_search(): void
    {
        $this->get('/journey-suggestions?from=A&to=C')->assertOk();
        $this->get('/journey-suggestions?from=A&to=C')->assertOk();
        $this->assertCount(1, Http::recorded(fn ($r) => str_contains($r->url(), '/network/sync')));
    }

    public function test_only_admin_can_manage_or_synchronize_network(): void
    {
        $this->get('/admin/network')->assertRedirect(route('login'));
        foreach (['Guest','Staff'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/network')->assertForbidden();
            $this->post('/admin/network/sync')->assertForbidden();
        }
        $this->actingAs($this->user('Admin'))->get('/admin/network')->assertOk()->assertSee('Sơ đồ kết nối');
        $this->post('/admin/network/sync')->assertSessionHas('success');
    }

    public function test_arango_outage_is_visible_and_does_not_prevent_searching_trips(): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['nosql.test/*'=>Http::response([],503)]);
        $this->get('/journey-suggestions?from=A&to=C')->assertOk()->assertSee('Chưa kết nối được mạng lưới tuyến');
        $this->get('/')->assertOk();
        $this->actingAs($this->user('Admin'))->post('/admin/network/sync')->assertSessionHasErrors('network')->assertSessionMissing('success');
    }
}
