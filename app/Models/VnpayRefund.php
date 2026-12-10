<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VnpayRefund extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:0', 'last_checked_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function attempt()
    {
        return $this->belongsTo(VnpayAttempt::class, 'vnpay_attempt_id');
    }
}
