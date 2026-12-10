<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiemDonTra extends Model
{
    protected $table = 'diem_don_tra';

    protected $fillable = ['tuyen_id', 'ten', 'dia_chi', 'thu_tu', 'so_phut', 'cho_don', 'cho_tra', 'is_active'];

    protected function casts(): array
    {
        return ['cho_don' => 'boolean', 'cho_tra' => 'boolean', 'is_active' => 'boolean'];
    }

    public function tuyen()
    {
        return $this->belongsTo(Tuyen::class, 'tuyen_id');
    }
}
