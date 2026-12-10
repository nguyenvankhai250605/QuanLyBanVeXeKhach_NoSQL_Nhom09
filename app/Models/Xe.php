<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Xe extends Model
{
    protected $table = 'xe';

    protected $fillable = ['bien_so', 'hang_xe', 'loai_xe', 'so_tang', 'so_ghe', 'is_active', 'nam_san_xuat', 'tien_ich', 'mau_ghe'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function ghes()
    {
        return $this->hasMany(Ghe::class, 'xe_id')->orderBy('tang')->orderBy('so_ghe');
    }
}
