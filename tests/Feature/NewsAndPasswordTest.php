<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\NguoiDung;
use App\Services\PasswordResetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewsAndPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'Guest'): NguoiDung
    {
        return NguoiDung::create(['ho_ten' => 'Người dùng', 'email' => strtolower($role).'@test.local', 'password' => 'OldPassword123', 'role' => $role]);
    }

    public function test_only_admin_can_create_update_and_delete_public_news_with_safe_content(): void
    {
        $admin = $this->user('Admin');
        $this->actingAs($admin)->get('/admin/news')->assertOk();
        $this->get('/admin/news/create')->assertOk();
        $this->post('/admin/news', ['title' => 'Tin mới', 'subtitle' => 'Mô tả', 'content' => 'Nội dung <script>alert(1)</script>'])->assertRedirect('/admin/news');
        $item = News::firstOrFail();
        $this->get('/news/'.$item->id)->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/')->assertSee('Tin mới');
        $this->get('/admin/news/'.$item->id.'/edit')->assertOk();
        $this->put('/admin/news/'.$item->id, ['title' => 'Tin đã sửa', 'content' => 'Nội dung cập nhật'])->assertRedirect('/admin/news');
        $this->get('/news')->assertSee('Tin đã sửa');
        $this->get('/admin/news?q=khongtimthay')->assertOk()->assertDontSee('Tin đã sửa');
        $this->delete('/admin/news/'.$item->id)->assertRedirect('/admin/news');
        $this->get('/news/'.$item->id)->assertNotFound();
        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_permissions_and_validation(): void
    {
        $this->get('/admin/news')->assertRedirect(route('login'));
        foreach (['Guest', 'Staff'] as $role) {
            $this->actingAs($this->user($role));
            $this->get('/admin/news')->assertForbidden();
            $this->post('/admin/news', ['title' => 'Không được tạo', 'content' => 'Nội dung'])->assertForbidden();
            $this->put('/admin/news/1', [])->assertForbidden();
            $this->delete('/admin/news/1')->assertForbidden();
        }
        $this->actingAs($this->user('Admin'));
        $this->post('/admin/news', ['title' => '', 'content' => ''])->assertSessionHasErrors(['title', 'content']);
        $this->post('/admin/news', ['title' => str_repeat('x', 201), 'content' => 'Nội dung'])->assertSessionHasErrors('title');
        $this->post('/admin/news', ['title' => 'Ảnh sai', 'content' => 'Nội dung', 'image' => UploadedFile::fake()->createWithContent('bad.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>')])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_image_can_be_uploaded_preserved_removed_and_deleted(): void
    {
        Storage::fake('public');
        $this->actingAs($this->user('Admin'));
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6XwAAAABJRU5ErkJggg==');
        $payload = ['title' => 'Ảnh minh họa', 'content' => 'Nội dung', 'image' => UploadedFile::fake()->createWithContent('photo.png', $png)];
        $this->post('/admin/news', $payload)->assertSessionHasNoErrors();
        $item = News::firstOrFail();
        $path = $item->image_url;
        $this->assertStringStartsWith('storage/news/', $path);
        Storage::disk('public')->assertExists(substr($path, 8));
        $this->get('/news/'.$item->id)->assertOk()->assertSee(asset($path));
        $this->put('/admin/news/'.$item->id, ['title' => 'Đổi chữ', 'content' => 'Nội dung'])->assertSessionHasNoErrors();
        $this->assertSame($path, $item->fresh()->image_url);
        $payload['image'] = UploadedFile::fake()->createWithContent('replacement.png', $png);
        $this->put('/admin/news/'.$item->id, $payload)->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing(substr($path, 8));
        $replacement = $item->fresh()->image_url;
        Storage::disk('public')->assertExists(substr($replacement, 8));
        $this->put('/admin/news/'.$item->id, ['title' => 'Bỏ ảnh', 'content' => 'Nội dung', 'remove_image' => 1])->assertSessionHasNoErrors();
        $this->assertNull($item->fresh()->image_url);
        Storage::disk('public')->assertMissing(substr($replacement, 8));
        $payload['image'] = UploadedFile::fake()->createWithContent('new.png', $png);
        $this->put('/admin/news/'.$item->id, $payload)->assertSessionHasNoErrors();
        $path = $item->fresh()->image_url;
        $this->delete('/admin/news/'.$item->id)->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing(substr($path, 8));
    }

    public function test_seed_images_and_legacy_uploads_keep_working_after_storage_upgrade(): void
    {
        Storage::fake('public');
        $this->actingAs($this->user('Admin'));
        $seed = News::create(['title' => 'Ảnh có sẵn', 'content' => 'Nội dung', 'image_url' => 'images/Nui.jpg']);
        $this->delete('/admin/news/'.$seed->id)->assertSessionHasNoErrors();
        $this->assertFileExists(public_path('images/Nui.jpg'));
        $relative = 'uploads/news/'.\Illuminate\Support\Str::uuid().'.png';
        \Illuminate\Support\Facades\File::ensureDirectoryExists(public_path('uploads/news'));
        file_put_contents(public_path($relative), 'legacy fixture');
        try {
            $legacy = News::create(['title' => 'Ảnh cũ', 'content' => 'Nội dung', 'image_url' => $relative]);
            $this->get('/news/'.$legacy->id)->assertOk()->assertSee(asset($relative));
            $this->put('/admin/news/'.$legacy->id, ['title' => 'Giữ ảnh', 'content' => 'Nội dung'])->assertSessionHasNoErrors();
            $this->assertFileExists(public_path($relative));
            $this->put('/admin/news/'.$legacy->id, ['title' => 'Bỏ ảnh', 'content' => 'Nội dung', 'remove_image' => 1])->assertSessionHasNoErrors();
            $this->assertFileDoesNotExist(public_path($relative));
        } finally {
            @unlink(public_path($relative));
        }
    }

    public function test_failed_news_database_write_cleans_up_new_storage_image(): void
    {
        Storage::fake('public');
        $this->partialMock(\App\Repositories\NewsRepository::class, function ($mock) {
            $mock->shouldReceive('create')->once()->andThrow(new \RuntimeException('database write failed'));
        });
        $image = UploadedFile::fake()->createWithContent('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6XwAAAABJRU5ErkJggg=='));
        try {
            app(\App\Services\NewsService::class)->save(['title' => 'Tin', 'content' => 'Nội dung', 'image' => $image]);
            $this->fail('Expected database write failure.');
        } catch (\RuntimeException $e) {
            $this->assertSame('database write failed', $e->getMessage());
        }
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_registration_displays_code_once_and_stores_only_hash(): void
    {
        $this->post('/account/register', ['ho_ten' => 'Khách mới', 'email' => 'new@test.local', 'password' => 'Password123', 'password_confirmation' => 'Password123'])->assertRedirect(route('recovery.show'));
        $code = session('new_recovery_code');
        $this->assertNotEmpty($code);
        $user = NguoiDung::where('email', 'new@test.local')->firstOrFail();
        $this->assertNotSame($code, $user->recovery_code_hash);
        $this->assertTrue(Hash::check(str_replace('-', '', $code), $user->recovery_code_hash));
        $this->get('/account/recovery-code')->assertOk()->assertSee($code)->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/account/recovery-code')->assertRedirect(route('login'));
        $this->assertArrayNotHasKey('recovery_code_hash', $user->toArray());
    }

    public function test_profile_requires_current_password_and_replaces_existing_code(): void
    {
        $user = $this->user();
        $this->actingAs($user);
        $this->post('/account/recovery-code', ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertNull($user->fresh()->recovery_code_hash);
        $this->post('/account/recovery-code', ['current_password' => 'OldPassword123'])->assertRedirect(route('recovery.show'));
        $old = session('new_recovery_code');
        $this->get('/account/recovery-code')->assertSee($old);
        $this->post('/account/recovery-code', ['current_password' => 'OldPassword123'])->assertRedirect(route('recovery.show'));
        $new = session('new_recovery_code');
        $this->assertNotSame($old, $new);
        $this->assertFalse(Hash::check(str_replace('-', '', $old), $user->fresh()->recovery_code_hash));
        $this->assertTrue(Hash::check(str_replace('-', '', $new), $user->fresh()->recovery_code_hash));
    }

    public function test_recovery_resets_password_rotates_code_and_prevents_replay(): void
    {
        $user = $this->user();
        $service = app(PasswordResetService::class);
        $code = $service->regenerate($user, 'OldPassword123');
        $data = ['email' => ' GUEST@Test.Local ', 'recovery_code' => strtolower(str_replace('-', ' ', $code)), 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'];
        $this->get('/account/forgot-password')->assertOk();
        $this->post('/account/reset-password', $data)->assertRedirect(route('recovery.show'));
        $new = session('new_recovery_code');
        $this->assertNotSame($code, $new);
        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->get('/account/recovery-code')->assertOk()->assertSee($new);
        $this->post('/account/reset-password', $data)->assertSessionHasErrors('recovery_code');
        $this->post('/account/login', ['email' => $user->email, 'password' => 'OldPassword123'])->assertSessionHasErrors();
        $this->post('/account/login', ['email' => $user->email, 'password' => 'NewPassword123'])->assertRedirect('/');
    }

    public function test_wrong_unknown_locked_or_missing_recovery_code_does_not_change_password(): void
    {
        $user = $this->user();
        $code = app(PasswordResetService::class)->regenerate($user, 'OldPassword123');
        $data = ['email' => $user->email, 'recovery_code' => 'WRONG', 'password' => 'NewPassword123', 'password_confirmation' => 'NewPassword123'];
        $this->post('/account/reset-password', $data)->assertSessionHasErrors('recovery_code');
        $this->assertNull(session('_old_input.recovery_code'));
        $data['email'] = 'unknown@test.local';
        $data['recovery_code'] = $code;
        $this->post('/account/reset-password', $data)->assertSessionHasErrors('recovery_code');
        $data['email'] = $user->email;
        $user->update(['is_active' => false]);
        $this->post('/account/reset-password', $data)->assertSessionHasErrors('recovery_code');
        $this->assertTrue(Hash::check('OldPassword123', $user->fresh()->password));
        $user->update(['is_active' => true, 'recovery_code_hash' => null]);
        $this->post('/account/reset-password', $data)->assertSessionHasErrors('recovery_code');
    }

    public function test_recovery_validates_confirmation_and_throttles_attempts(): void
    {
        $data = ['email' => 'guest@test.local', 'recovery_code' => 'not-valid', 'password' => 'NewPassword123', 'password_confirmation' => 'Different123'];
        $this->post('/account/reset-password', $data)->assertSessionHasErrors('password');
        $data['password_confirmation'] = $data['password'];
        for ($i = 0; $i < 4; $i++) {
            $this->post('/account/reset-password', $data)->assertSessionHasErrors('recovery_code');
        }
        $this->post('/account/reset-password', $data)->assertTooManyRequests();
    }
}
