<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nguoi_dung', function (Blueprint $t) {
            $t->id();
            $t->string('ho_ten', 100);
            $t->string('email')->unique();
            $t->string('phone', 20)->nullable();
            $t->string('password');
            $t->string('role', 20)->default('Guest');
            $t->boolean('is_active')->default(true);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('tuyen', function (Blueprint $t) {
            $t->id();
            $t->string('diem_di', 100);
            $t->string('diem_den', 100);
            $t->unsignedInteger('khoang_cach_km')->nullable();
            $t->unsignedInteger('thoi_gian_du_kien_ph')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['diem_di', 'diem_den']);
        });
        Schema::create('xe', function (Blueprint $t) {
            $t->id();
            $t->string('bien_so', 32)->unique();
            $t->string('hang_xe', 64)->nullable();
            $t->string('loai_xe', 32);
            $t->unsignedTinyInteger('so_tang')->default(1);
            $t->unsignedSmallInteger('so_ghe');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('ghe', function (Blueprint $t) {
            $t->id();
            $t->foreignId('xe_id')->constrained('xe');
            $t->string('so_ghe', 10);
            $t->unsignedTinyInteger('tang')->default(1);
            $t->string('ghi_chu')->nullable();
            $t->timestamps();
            $t->unique(['xe_id', 'so_ghe']);
        });
        Schema::create('lich_chay', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tuyen_id')->constrained('tuyen');
            $t->foreignId('xe_id')->constrained('xe');
            $t->date('ngay_khoi_hanh');
            $t->time('gio_khoi_hanh');
            $t->decimal('gia_ve', 12, 0);
            $t->string('trang_thai', 20)->default('Open');
            $t->timestamps();
            $t->index(['ngay_khoi_hanh', 'trang_thai']);
            $t->unique(['xe_id', 'ngay_khoi_hanh', 'gio_khoi_hanh']);
        });
        Schema::create('dat_ve', function (Blueprint $t) {
            $t->id();
            $t->foreignId('nguoi_dung_id')->constrained('nguoi_dung');
            $t->foreignId('lich_chay_id')->constrained('lich_chay');
            $t->decimal('tong_tien', 12, 0)->default(0);
            $t->string('trang_thai', 20)->default('Pending');
            $t->timestamps();
            $t->index(['nguoi_dung_id', 'trang_thai']);
        });
        Schema::create('ct_dat_ve', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dat_ve_id')->constrained('dat_ve');
            $t->foreignId('ghe_id')->constrained('ghe');
            $t->decimal('don_gia', 12, 0);
            $t->timestamps();
            $t->unique(['dat_ve_id', 'ghe_id']);
        });
        // Một ghế chỉ có một lượt giữ còn hiệu lực trên cùng chuyến.
        Schema::create('giu_ghe', function (Blueprint $t) {
            $t->foreignId('lich_chay_id')->constrained('lich_chay');
            $t->foreignId('ghe_id')->constrained('ghe');
            $t->foreignId('dat_ve_id')->constrained('dat_ve');
            $t->primary(['lich_chay_id', 'ghe_id']);
        });
        Schema::create('thanh_toan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dat_ve_id')->unique()->constrained('dat_ve');
            $t->decimal('so_tien', 12, 0);
            $t->string('provider', 50);
            $t->string('provider_ref', 100)->nullable();
            $t->string('trang_thai', 20)->default('Success');
            $t->timestamps();
        });
        Schema::create('ve', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dat_ve_id')->unique()->constrained('dat_ve');
            $t->string('ma_ve', 40)->unique();
            $t->string('qr_code_path')->nullable();
            $t->string('pdf_path')->nullable();
            $t->timestamps();
        });
        Schema::create('news', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->string('subtitle', 200)->nullable();
            $t->string('image_url', 500)->nullable();
            $t->text('content')->nullable();
            $t->timestamps();
        });
        Schema::create('lien_he', function (Blueprint $t) {
            $t->id();
            $t->string('loai', 20);
            $t->string('ho_ten', 100);
            $t->string('email');
            $t->string('phone', 20)->nullable();
            $t->text('noi_dung');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['lien_he', 'news', 've', 'thanh_toan', 'giu_ghe', 'ct_dat_ve', 'dat_ve', 'lich_chay', 'ghe', 'xe', 'tuyen', 'nguoi_dung'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
