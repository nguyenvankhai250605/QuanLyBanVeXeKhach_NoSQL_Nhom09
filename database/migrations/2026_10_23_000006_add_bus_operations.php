<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('xe', function (Blueprint $t) {
            $t->unsignedSmallInteger('nam_san_xuat')->nullable();
            $t->text('tien_ich')->nullable();
            $t->string('mau_ghe', 20)->default('2-2');
        });
        Schema::table('ghe', function (Blueprint $t) {
            $t->unsignedSmallInteger('hang')->nullable();
            $t->unsignedTinyInteger('cot')->nullable();
        });
        Schema::table('lich_chay', function (Blueprint $t) {
            $t->dateTime('ket_thuc_at')->nullable()->index();
        });
        Schema::create('diem_don_tra', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tuyen_id')->constrained('tuyen');
            $t->string('ten', 150);
            $t->string('dia_chi', 255);
            $t->unsignedSmallInteger('thu_tu');
            $t->unsignedSmallInteger('so_phut')->default(0);
            $t->boolean('cho_don')->default(true);
            $t->boolean('cho_tra')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['tuyen_id', 'thu_tu']);
        });
        Schema::table('dat_ve', function (Blueprint $t) {
            $t->dateTime('het_han_luc')->nullable()->index();
            $t->string('ly_do_huy', 255)->nullable();
            $t->dateTime('huy_luc')->nullable();
            $t->foreignId('diem_don_id')->nullable()->constrained('diem_don_tra');
            $t->foreignId('diem_tra_id')->nullable()->constrained('diem_don_tra');
            $t->string('diem_don_text')->nullable();
            $t->string('diem_tra_text')->nullable();
            $t->dateTime('gio_don')->nullable();
            $t->dateTime('gio_tra')->nullable();
        });
        Schema::table('ct_dat_ve', function (Blueprint $t) {
            $t->string('ten_hanh_khach', 100)->nullable();
            $t->string('sdt_hanh_khach', 20)->nullable();
            $t->string('ghi_chu', 255)->nullable();
        });
        Schema::table('ve', function (Blueprint $t) {
            $t->dateTime('da_soat_luc')->nullable();
            $t->foreignId('nguoi_soat_id')->nullable()->constrained('nguoi_dung');
        });
        Schema::table('lien_he', function (Blueprint $t) {
            $t->string('trang_thai_xu_ly', 20)->default('New');
            $t->foreignId('nguoi_xu_ly_id')->nullable()->constrained('nguoi_dung');
            $t->text('ghi_chu')->nullable();
        });
        // Preserve IDs, transactions, refunds and issued tickets. Legacy bookings receive a bounded hold.
        DB::table('dat_ve')->where('trang_thai', 'Pending')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $r) {
                $trip = DB::table('lich_chay')->find($r->lich_chay_id);
                $limit = Carbon::parse($r->created_at)->addMinutes(15);
                $depart = Carbon::parse(substr($trip->ngay_khoi_hanh, 0, 10).' '.$trip->gio_khoi_hanh);
                DB::table('dat_ve')->where('id', $r->id)->update(['het_han_luc' => $limit->min($depart)]);
            }
        });
        DB::table('lich_chay')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $r) {
                $minutes = DB::table('tuyen')->where('id', $r->tuyen_id)->value('thoi_gian_du_kien_ph');
                if ($minutes > 0) {
                    DB::table('lich_chay')->where('id', $r->id)->update(['ket_thuc_at' => Carbon::parse(substr($r->ngay_khoi_hanh, 0, 10).' '.$r->gio_khoi_hanh)->addMinutes($minutes)]);
                }
            }
        });
        // Map existing visual positions without renaming seats.
        foreach (DB::table('xe')->get() as $bus) {
            foreach (DB::table('ghe')->where('xe_id', $bus->id)->orderBy('tang')->orderBy('so_ghe')->get()->groupBy('tang') as $floor) {
                foreach ($floor->values() as $i => $s) {
                    DB::table('ghe')->where('id', $s->id)->update(['hang' => intdiv($i, 4) + 1, 'cot' => $i % 4 + 1]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('lien_he', function (Blueprint $t) {
            $t->dropConstrainedForeignId('nguoi_xu_ly_id');
            $t->dropColumn(['trang_thai_xu_ly', 'ghi_chu']);
        });
        Schema::table('ve', function (Blueprint $t) {
            $t->dropConstrainedForeignId('nguoi_soat_id');
            $t->dropColumn('da_soat_luc');
        });
        Schema::table('ct_dat_ve', fn (Blueprint $t) => $t->dropColumn(['ten_hanh_khach', 'sdt_hanh_khach', 'ghi_chu']));
        Schema::table('dat_ve', function (Blueprint $t) {
            $t->dropIndex(['het_han_luc']);
            $t->dropConstrainedForeignId('diem_don_id');
            $t->dropConstrainedForeignId('diem_tra_id');
            $t->dropColumn(['het_han_luc', 'ly_do_huy', 'huy_luc', 'diem_don_text', 'diem_tra_text', 'gio_don', 'gio_tra']);
        });
        Schema::dropIfExists('diem_don_tra');
        Schema::table('lich_chay', function (Blueprint $t) {
            $t->dropIndex(['ket_thuc_at']);
            $t->dropColumn('ket_thuc_at');
        });
        Schema::table('ghe', fn (Blueprint $t) => $t->dropColumn(['hang', 'cot']));
        Schema::table('xe', fn (Blueprint $t) => $t->dropColumn(['nam_san_xuat', 'tien_ich', 'mau_ghe']));
    }
};
