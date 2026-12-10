<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vnpay_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dat_ve_id')->constrained('dat_ve');
            $t->string('reference', 40)->unique();
            $t->decimal('amount', 12, 0);
            $t->string('status', 20)->default('Pending');
            $t->timestamp('expires_at');
            $t->string('response_code', 2)->nullable();
            $t->string('transaction_status', 2)->nullable();
            $t->string('transaction_no', 20)->nullable()->unique();
            $t->timestamp('paid_at')->nullable();
            $t->string('review_reason', 200)->nullable();
            $t->timestamps();
            $t->index(['dat_ve_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vnpay_attempts');
    }
};
