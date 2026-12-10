<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VnpayAttempt extends Model
{
    public function adminPriority(): int
    {
        return match ($this->refund?->status) {
            'Sending', 'Processing', 'Unknown' => 60,
            'Rejected' => 50,
            'Succeeded' => 25,
            default => match ($this->status) {
                'Review' => 40,
                'Succeeded' => 30,
                'Pending' => $this->expires_at->isFuture() ? 20 : 5,
                default => 0,
            },
        };
    }

    public function adminStatusLabel(): string
    {
        if ($this->refund) {
            return ['Sending' => 'Đang xử lý hoàn tiền', 'Processing' => 'Đang xử lý hoàn tiền', 'Unknown' => 'Hoàn tiền cần kiểm tra', 'Rejected' => 'Hoàn tiền bị từ chối', 'Succeeded' => 'Đã hoàn tiền'][$this->refund->status] ?? $this->refund->status;
        }

        return match ($this->status) {
            'Succeeded' => 'Đã thanh toán',
            'Review' => 'Cần đối soát',
            'Pending' => $this->expires_at->isPast() ? 'Yêu cầu đã hết hạn' : 'Chờ thanh toán',
            default => 'Thanh toán không thành công',
        };
    }

    protected $table = 'vnpay_attempts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:0', 'expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function refund()
    {
        return $this->hasOne(VnpayRefund::class);
    }

    public function events()
    {
        return $this->hasMany(VnpayEvent::class)->orderByDesc('id');
    }

    public function booking()
    {
        return $this->belongsTo(DatVe::class, 'dat_ve_id');
    }
}
