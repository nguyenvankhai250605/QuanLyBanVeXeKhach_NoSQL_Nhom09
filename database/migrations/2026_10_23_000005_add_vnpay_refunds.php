<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vnpay_attempts', function (Blueprint $t) {
            $t->string('case_status', 20)->default('Open');
            $t->text('admin_note')->nullable();
            $t->foreignId('handled_by')->nullable()->constrained('nguoi_dung');
        });
        Schema::create('vnpay_refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vnpay_attempt_id')->unique()->constrained('vnpay_attempts');
            $t->foreignId('created_by')->constrained('nguoi_dung');
            $t->string('request_id', 32)->unique();
            $t->string('status', 20)->default('Sending');
            $t->decimal('amount', 12, 0);
            $t->string('reason', 255);
            $t->string('request_date', 14);
            $t->string('response_code', 2)->nullable();
            $t->string('transaction_status', 2)->nullable();
            $t->string('transaction_no', 20)->nullable()->unique();
            $t->string('last_message', 500)->nullable();
            $t->timestamp('last_checked_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('vnpay_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vnpay_attempt_id')->constrained('vnpay_attempts');
            $t->foreignId('actor_id')->nullable()->constrained('nguoi_dung');
            $t->string('action', 40);
            $t->text('description');
            $t->timestamp('created_at')->useCurrent();
        });
        // Earlier versions only changed a local flag on cancellation; no Refund API was called.
        DB::table('thanh_toan')->where('provider', 'VNPAY Sandbox')->where('trang_thai', 'Refunded')->update(['trang_thai' => 'RefundPending']);
    }

    public function down(): void
    {
        Schema::dropIfExists('vnpay_events');
        Schema::dropIfExists('vnpay_refunds');
        Schema::table('vnpay_attempts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('handled_by');
            $t->dropColumn(['case_status', 'admin_note']);
        });
    }
};
