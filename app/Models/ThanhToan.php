<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThanhToan extends Model
{
    protected $table = 'thanh_toan';

    protected $fillable = ['dat_ve_id', 'so_tien', 'provider', 'provider_ref', 'trang_thai'];

    protected function casts(): array
    {
        return ['so_tien' => 'decimal:0'];
    }
}
