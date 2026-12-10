<?php
namespace Tests\Feature;

use App\Models\{NguoiDung, Tuyen, Xe, Ghe, LichChay, DatVe, News, Ve};
use App\Services\{CommunityService, RedisTripService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NoSqlIntegrationTest extends TestCase
{
    use RefreshDatabase;
    private NguoiDung $customer;
    private LichChay $trip;
    private News $news;
    protected function setUp(): void
    {
        parent::setUp();
        config(['nosql.enabled'=>false]);
        $this->customer = NguoiDung::create(['ho_ten'=>'Khách thử','email'=>'nosql@test.local','password'=>'Password123','role'=>'Guest','is_active'=>true]);
        $route = Tuyen::create(['diem_di'=>'TP.Hồ Chí Minh','diem_den'=>'Cần Thơ','is_active'=>true]);
        $bus = Xe::create(['bien_so'=>'51B-TEST','loai_xe'=>'Ghế','so_ghe'=>1,'so_tang'=>1,'is_active'=>true]);
        Ghe::create(['xe_id'=>$bus->id,'so_ghe'=>'A01','tang'=>1]);
        $this->trip = LichChay::create(['tuyen_id'=>$route->id,'xe_id'=>$bus->id,'ngay_khoi_hanh'=>today()->subDays(2),'gio_khoi_hanh'=>'07:00','gia_ve'=>100000,'trang_thai'=>'Closed']);
        $this->news = News::create(['title'=>'Tin mẫu','content'=>'Nội dung']);
        config(['nosql.enabled'=>true,'nosql.url'=>'http://nosql.test','nosql.token'=>'test-secret']);
        Http::preventStrayRequests();
        $this->fake([
            'nosql.test/content/*'=>Http::response(['items'=>[],'total'=>0,'page'=>1,'per_page'=>10]),
            'nosql.test/stats/reviews*'=>Http::response(['items'=>[]]),
            'nosql.test/events*'=>Http::response(['ok'=>true]),
            'nosql.test/recent/*'=>Http::response(['ids'=>[],'ttl'=>-2]),
            'nosql.test/cache-invalidate'=>Http::response(['ok'=>true]),
            'nosql.test/network/sync'=>Http::response(['routes'=>10,'version'=>'test']),
            'nosql.test/health'=>Http::response(['mongodb'=>'ok','redis'=>'ok','cassandra'=>'ok']),
        ]);
    }
    private function fake(array $patterns): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::preventStrayRequests();
        Http::fake($patterns);
    }
    private function ticket(): void
    {
        config(['nosql.enabled'=>false]);
        $booking = DatVe::create(['nguoi_dung_id'=>$this->customer->id,'lich_chay_id'=>$this->trip->id,'tong_tien'=>100000,'trang_thai'=>'Paid']);
        Ve::create(['dat_ve_id'=>$booking->id,'ma_ve'=>'TEST-NOSQL']);
        config(['nosql.enabled'=>true]);
    }
    public function test_review_requires_paid_ticket_and_past_departure(): void
    {
        $this->actingAs($this->customer)->post('/trips/'.$this->trip->id.'/reviews',['rating'=>5,'content'=>'Tốt'])->assertSessionHasErrors('content');
        Http::assertNothingSent();
        $this->ticket();
        $this->post('/trips/'.$this->trip->id.'/reviews',['rating'=>5,'content'=>'Tốt','userId'=>999,'displayName'=>'Giả'])->assertRedirect(route('trip.detail',$this->trip->id));
        Http::assertSent(fn($r)=>$r->method()==='POST' && str_ends_with($r->url(),'/content/reviews') && $r['userId']===$this->customer->id && $r['displayName']==='Khách thử' && $r->hasHeader('X-NoSQL-Token','test-secret'));
    }
    public function test_future_trip_cannot_be_reviewed_even_with_paid_ticket(): void
    {
        $this->ticket(); config(['nosql.enabled'=>false]);
        $this->trip->update(['ngay_khoi_hanh'=>today()->addDays(2)]); config(['nosql.enabled'=>true]);
        $this->actingAs($this->customer)->post('/trips/'.$this->trip->id.'/reviews',['rating'=>5,'content'=>'Tốt'])->assertSessionHasErrors('content');
        Http::assertNothingSent();
    }
    public function test_comment_uses_session_identity_and_requires_real_parent(): void
    {
        $this->actingAs($this->customer)->post('/news/'.$this->news->id.'/comments',['content'=>'Bình luận','userId'=>99])->assertSessionHasNoErrors();
        Http::assertSent(fn($r)=>str_ends_with($r->url(),'/content/news_comments') && $r['userId']===$this->customer->id && $r['newsId']===$this->news->id);
        $this->post('/news/99999/comments',['content'=>'Sai'])->assertNotFound();
    }
    public function test_update_and_delete_do_not_accept_actor_from_browser(): void
    {
        $id='0123456789abcdef01234567';
        $this->actingAs($this->customer)->put('/community/news_comments/'.$id,['content'=>'Đã sửa','actorId'=>999])->assertSessionHasNoErrors();
        Http::assertSent(fn($r)=>$r->method()==='PUT' && $r['actorId']===$this->customer->id);
        $this->delete('/community/news_comments/'.$id,['isAdmin'=>true,'actorId'=>999])->assertSessionHasNoErrors();
        Http::assertSent(fn($r)=>$r->method()==='DELETE' && $r['actorId']===$this->customer->id && $r['isAdmin']===false);
    }
    public function test_mongodb_write_error_does_not_report_success(): void
    {
        $this->fake(['nosql.test/*'=>Http::response(['detail'=>'unavailable'],503)]);
        $this->actingAs($this->customer)->post('/news/'.$this->news->id.'/comments',['content'=>'Thử'])->assertSessionHasErrors('content')->assertSessionMissing('success');
    }
    public function test_admin_pages_require_admin_and_render_with_unavailable_dependencies(): void
    {
        $this->actingAs($this->customer)->get('/admin/nosql')->assertForbidden();
        $this->get('/admin/activity')->assertForbidden();
        $this->customer->update(['role'=>'Admin']);
        $this->fake(['nosql.test/*'=>Http::response([],503)]);
        $this->get('/admin/nosql')->assertOk()->assertSee('Chưa kết nối');
        $this->get('/admin/activity?user='.$this->customer->id.'&month='.now()->format('Y-m'))->assertOk()->assertSee('Chưa kết nối được kho nhật ký');
    }
    public function test_trip_and_news_still_render_when_mongodb_is_down(): void
    {
        $this->fake(['nosql.test/*'=>Http::response([],503)]);
        $this->get('/detail/'.$this->trip->id)->assertOk()->assertSee('Chưa tải được nội dung cộng đồng');
        $this->get('/news/'.$this->news->id)->assertOk()->assertSee('Chưa tải được nội dung cộng đồng');
    }
    public function test_cache_hits_hydrate_trip_relations_and_invalidation_changes_key(): void
    {
        config(['nosql.enabled'=>false]);
        $this->trip->update(['ngay_khoi_hanh'=>today()->addDays(2),'trang_thai'=>'Open']);
        config(['nosql.enabled'=>true]);
        $trip=$this->trip->fresh(['tuyen','xe']);
        $payload=json_encode(['items'=>[$trip->getAttributes()],'routes'=>[$trip->tuyen->getAttributes()],'buses'=>[$trip->xe->getAttributes()],'total'=>1,'page'=>1]);
        $this->fake(['nosql.test/cache/*'=>Http::response(['version'=>str_repeat('a',32),'value'=>$payload]),'nosql.test/cache-invalidate'=>Http::response(['ok'=>true])]);
        $service=app(RedisTripService::class);
        $result=$service->search([],fn()=>throw new \RuntimeException('Cache should hit'));
        $this->assertSame($trip->id,$result->first()->id);
        $this->assertSame($trip->tuyen->ten_tuyen,$result->first()->tuyen->ten_tuyen);
        $first=Http::recorded()[0][0]->url();
        $service->invalidate();
        $service->search([],fn()=>throw new \RuntimeException('Cache should hit'));
        $last=Http::recorded()->last()[0]->url();
        $this->assertNotSame($first,$last);
    }
    public function test_display_escapes_comment_html(): void
    {
        $this->fake(['nosql.test/content/news_comments*'=>Http::response(['items'=>[['id'=>'0123456789abcdef01234567','userId'=>$this->customer->id,'newsId'=>$this->news->id,'displayName'=>'Khách','content'=>'<script>alert(1)</script>','createdAt'=>now()->toIso8601String()]],'total'=>1])]);
        $this->get('/news/'.$this->news->id)->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;',false)->assertDontSee('<script>alert(1)</script>',false);
    }
    public function test_demo_command_creates_past_paid_ticket_and_json_examples(): void
    {
        $this->artisan('nosql:demo')->assertSuccessful();
        $customer = NguoiDung::where('email', 'khach@vexe.local')->firstOrFail();
        $this->assertTrue(DatVe::where('nguoi_dung_id',$customer->id)->where('trang_thai','Paid')->whereHas('ve')->exists());
        $this->assertFileExists(storage_path('app/nosql-demo/reviews.json'));
        $this->assertFileExists(storage_path('app/nosql-demo/news_comments.json'));
    }
}
