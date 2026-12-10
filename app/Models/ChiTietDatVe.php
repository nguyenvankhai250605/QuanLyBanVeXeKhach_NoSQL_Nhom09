<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChiTietDatVe extends Model
{
    protected $table = 'ct_dat_ve';

    protected $fillable = ['dat_ve_id', 'ghe_id', 'don_gia', 'ten_hanh_khach', 'sdt_hanh_khach', 'ghi_chu'];

    protected function casts(): array
    {
        return ['don_gia' => 'decimal:0'];
    }

    public function ghe()
    {
        return $this->belongsTo(Ghe::class, 'ghe_id');
    }
}
