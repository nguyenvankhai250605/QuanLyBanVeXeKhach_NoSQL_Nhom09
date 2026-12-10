<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DatVe extends Model
{
    protected $table = 'dat_ve';

    protected $fillable = ['nguoi_dung_id', 'lich_chay_id', 'tong_tien', 'trang_thai', 'het_han_luc', 'ly_do_huy', 'huy_luc', 'diem_don_id', 'diem_tra_id', 'diem_don_text', 'diem_tra_text', 'gio_don', 'gio_tra'];

    protected function casts(): array
    {
        return ['tong_tien' => 'decimal:0', 'het_han_luc' => 'datetime', 'huy_luc' => 'datetime', 'gio_don' => 'datetime', 'gio_tra' => 'datetime'];
    }

    public function nguoiDung()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_dung_id');
    }

    public function lichChay()
    {
        return $this->belongsTo(LichChay::class, 'lich_chay_id');
    }

    public function chiTiets()
    {
        return $this->hasMany(ChiTietDatVe::class, 'dat_ve_id');
    }

    public function ve()
    {
        return $this->hasOne(Ve::class, 'dat_ve_id');
    }

    public function vnpayAttempts()
    {
        return $this->hasMany(VnpayAttempt::class, 'dat_ve_id');
    }

    public function thanhToan()
    {
        return $this->hasOne(ThanhToan::class, 'dat_ve_id');
    }
}
