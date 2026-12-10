<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class LichChay extends Model
{
    protected $table = 'lich_chay';

    protected $fillable = ['tuyen_id', 'xe_id', 'ngay_khoi_hanh', 'gio_khoi_hanh', 'gia_ve', 'trang_thai', 'ket_thuc_at'];

    protected function casts(): array
    {
        return ['ngay_khoi_hanh' => 'date', 'gia_ve' => 'decimal:0', 'ket_thuc_at' => 'datetime'];
    }

    public function reservations()
    {
        return $this->hasMany(DatVe::class, 'lich_chay_id');
    }

    public function tuyen()
    {
        return $this->belongsTo(Tuyen::class, 'tuyen_id');
    }

    public function xe()
    {
        return $this->belongsTo(Xe::class, 'xe_id');
    }

    public function getKhoiHanhAtAttribute()
    {
        return Carbon::parse($this->ngay_khoi_hanh->format('Y-m-d').' '.$this->gio_khoi_hanh);
    }
}
