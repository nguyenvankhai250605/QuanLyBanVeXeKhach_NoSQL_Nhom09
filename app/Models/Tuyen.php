<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tuyen extends Model
{
    protected $table = 'tuyen';

    protected $fillable = ['diem_di', 'diem_den', 'khoang_cach_km', 'thoi_gian_du_kien_ph', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function lichChays()
    {
        return $this->hasMany(LichChay::class, 'tuyen_id');
    }

    public function getTenTuyenAttribute(): string
    {
        return $this->diem_di.' → '.$this->diem_den;
    }
}
