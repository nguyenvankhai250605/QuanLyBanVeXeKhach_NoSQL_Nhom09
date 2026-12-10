<?php

use App\Services\HoldService;
use App\Services\VnpayGateway;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('vnpay:check', function () {
    $gateway = app(VnpayGateway::class);
    $base = rtrim(config('app.url'), '/');
    $this->info('Mode: VNPAY Sandbox');
    $this->line('Return URL: '.(config('vnpay.return_url') ?: $base.'/payment/vnpay/return'));
    $this->line('IPN URL: '.$base.'/payment/vnpay/ipn');
    $this->line('Simulation: '.(config('vnpay.allow_simulation') ? 'enabled' : 'disabled'));
    if (! $gateway->configured()) {
        $this->error('Missing VNPAY_TMN_CODE or VNPAY_HASH_SECRET. Read VNPAY_SANDBOX.md.');

        return 1;
    }
    $this->info('Credentials present. This command does not contact VNPAY or verify merchant activation.');
    if (in_array(parse_url($base, PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'])) {
        $this->warn('Local URL: VNPAY cannot call IPN here. Use a public HTTPS URL/tunnel and register the IPN URL.');
    }

    return 0;
})->purpose('Check local VNPAY Sandbox configuration without displaying the secret');

Artisan::command('booking:expire', function () {
    $this->info('Đã trả ghế của '.app(HoldService::class)->releaseAll().' đơn hết hạn.');
})->purpose('Hủy đơn quá hạn giữ ghế');
Schedule::command('booking:expire')->everyMinute()->withoutOverlapping();

// Generate a private token shared by Laravel and the local Docker adapter.
\Illuminate\Support\Facades\Artisan::command('nosql:setup', function () {
    $path = base_path('.env');
    if (! is_file($path)) copy(base_path('.env.example'), $path);
    $text = file_get_contents($path);
    $values = ['NOSQL_ENABLED' => 'true'];
    if (! preg_match('/^NOSQL_URL=.+$/m', $text)) $values['NOSQL_URL'] = 'http://127.0.0.1:8091';
    if (! preg_match('/^ARANGO_ROOT_PASSWORD=.+$/m', $text)) $values['ARANGO_ROOT_PASSWORD'] = bin2hex(random_bytes(24));
    if (! preg_match('/^NOSQL_TOKEN=([a-f0-9]{64})$/m', $text)) $values['NOSQL_TOKEN'] = bin2hex(random_bytes(32));
    foreach ($values as $key => $value) {
        $text = preg_match('/^'.preg_quote($key,'/').'=/m', $text) ? preg_replace('/^'.preg_quote($key,'/').'=.*/m', $key.'='.$value, $text) : rtrim($text)."\n".$key.'='.$value."\n";
    }
    file_put_contents($path, $text);
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    $this->info('Đã cấu hình NoSQL. Tiếp theo: docker compose up -d --build');
});

\Illuminate\Support\Facades\Artisan::command('nosql:status', function () {
    try {
        $states = app(\App\Repositories\NoSql\Gateway::class)->request('GET','/health');
        $this->table(['Dịch vụ','Trạng thái'], collect($states)->map(fn($v,$k)=>[$k,$v])->values()->all());
        return in_array('unavailable', $states, true) ? 1 : 0;
    } catch (\Throwable $e) {
        $this->error('Chưa kết nối được adapter. Kiểm tra .env, token và docker compose ps.');
        return 1;
    }
});

\Illuminate\Support\Facades\Artisan::command('nosql:demo', function () {
    $gateway = app(\App\Repositories\NoSql\Gateway::class);
    try {
        $states = $gateway->request('GET', '/health');
        if (in_array('unavailable', $states, true)) { $this->error('Chờ cả bốn dịch vụ sẵn sàng: php artisan nosql:status'); return 1; }
    } catch (\Throwable $e) { $this->error('Adapter chưa sẵn sàng. Chạy nosql:status.'); return 1; }
    \Illuminate\Support\Facades\Artisan::call('db:seed', ['--force' => true]);
    $customer = \App\Models\NguoiDung::where('email','khach@vexe.local')->firstOrFail();
    $bus = \App\Models\Xe::firstOrFail(); $route = \App\Models\Tuyen::firstOrFail();
    $trip = \Illuminate\Support\Facades\DB::transaction(function () use ($customer,$bus,$route) {
        $trip = \App\Models\LichChay::firstOrCreate(['xe_id'=>$bus->id,'ngay_khoi_hanh'=>today()->subDays(2)->format('Y-m-d'),'gio_khoi_hanh'=>'06:00:00'], ['tuyen_id'=>$route->id,'gia_ve'=>180000,'trang_thai'=>'Closed']);
        $booking = \App\Models\DatVe::firstOrCreate(['nguoi_dung_id'=>$customer->id,'lich_chay_id'=>$trip->id], ['tong_tien'=>180000,'trang_thai'=>'Paid']);
        $seat = \App\Models\Ghe::where('xe_id',$bus->id)->firstOrFail();
        \App\Models\ChiTietDatVe::firstOrCreate(['dat_ve_id'=>$booking->id,'ghe_id'=>$seat->id], ['don_gia'=>180000]);
        \Illuminate\Support\Facades\DB::table('giu_ghe')->insertOrIgnore(['lich_chay_id'=>$trip->id,'ghe_id'=>$seat->id,'dat_ve_id'=>$booking->id]);
        \App\Models\ThanhToan::firstOrCreate(['dat_ve_id'=>$booking->id], ['so_tien'=>180000,'provider'=>'Cash','trang_thai'=>'Success']);
        \App\Models\Ve::firstOrCreate(['dat_ve_id'=>$booking->id], ['ma_ve'=>'DEMO'.\Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(16))]);
        return $trip;
    });
    $repo = app(\App\Repositories\NoSql\CommunityRepository::class);
    try {
        $base = ['userId'=>$customer->id, 'displayName'=>$customer->ho_ten];
        if (! $repo->list('reviews',['target'=>$trip->id,'user'=>$customer->id])['total']) $repo->create('reviews',$base+['lichChayId'=>$trip->id,'tuyenId'=>$trip->tuyen_id,'rating'=>5,'content'=>'Chuyến demo: xe sạch, khởi hành đúng giờ.']);
        $news = \App\Models\News::firstOrFail();
        if (! $repo->list('news_comments',['target'=>$news->id,'user'=>$customer->id])['total']) $repo->create('news_comments',$base+['newsId'=>$news->id,'content'=>'Thông tin hữu ích, cảm ơn nhà xe!']);
        $future = \App\Models\LichChay::whereDate('ngay_khoi_hanh','>',today())->firstOrFail();
        $gateway->request('POST','/recent/'.$customer->id,['trip'=>$future->id]);
        $gateway->request('POST','/events',['user_id'=>$customer->id,'action_type'=>'DEMO_DATA','target_id'=>(string)$trip->id,'description'=>'Dữ liệu minh họa do lệnh nosql:demo tạo']);
        $dir = storage_path('app/nosql-demo'); \Illuminate\Support\Facades\File::ensureDirectoryExists($dir);
        foreach (['reviews'=>['target'=>$trip->id], 'news_comments'=>['target'=>$news->id]] as $kind=>$filter) file_put_contents($dir.'/'.$kind.'.json',json_encode($repo->list($kind,$filter)['items'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
        app(\App\Services\GraphNetworkService::class)->sync();
        $this->line('Gợi ý hành trình: '.url('/journey-suggestions'));
        $this->info('Đã tạo dữ liệu demo. Tài khoản mẫu xem trong hướng dẫn trong cuộc trò chuyện (không ghi đè mật khẩu tài khoản đã có).');
        $this->line('Chuyến đã đi để thử đánh giá: '.url('/detail/'.$trip->id));
        $this->line('Tin để thử bình luận: '.url('/news/'.$news->id));
        $this->line('Nhật ký: user='.$customer->id.', tháng='.now()->format('Y-m'));
        return 0;
    } catch (\Throwable $e) { $this->error('Dữ liệu MySQL đã tạo; bước NoSQL chưa xong. Kiểm tra dịch vụ rồi chạy lại nosql:demo.'); return 1; }
});

Artisan::command('network:sync', function () {
    try {
        $result = app(\App\Services\GraphNetworkService::class)->sync();
        $this->info('Đã đồng bộ '.$result['routes'].' tuyến vào ArangoDB.');
        return 0;
    } catch (\Throwable $e) {
        $this->error('Chưa đồng bộ được. Kiểm tra nosql:status và kết nối ArangoDB.');
        return 1;
    }
})->purpose('Đồng bộ mạng lưới tuyến MySQL sang ArangoDB');
