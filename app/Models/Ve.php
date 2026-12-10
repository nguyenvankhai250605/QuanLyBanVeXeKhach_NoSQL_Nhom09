<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ve extends Model
{
    protected $table = 've';

    protected $fillable = ['dat_ve_id', 'ma_ve', 'qr_code_path', 'pdf_path', 'da_soat_luc', 'nguoi_soat_id'];

    public function booking()
    {
        return $this->belongsTo(DatVe::class, 'dat_ve_id');
    }

    public function checkedBy()
    {
        return $this->belongsTo(NguoiDung::class, 'nguoi_soat_id');
    }

    protected function casts(): array
    {
        return ['da_soat_luc' => 'datetime'];
    }
}
