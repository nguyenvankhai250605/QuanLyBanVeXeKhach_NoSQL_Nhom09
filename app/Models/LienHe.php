<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LienHe extends Model
{
    protected $table = 'lien_he';

    protected $fillable = ['loai', 'ho_ten', 'email', 'phone', 'noi_dung', 'trang_thai_xu_ly', 'nguoi_xu_ly_id', 'ghi_chu'];

    protected function casts(): array
    {
        return [];
    }
}
