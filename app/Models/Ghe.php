<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ghe extends Model
{
    protected $table = 'ghe';

    protected $fillable = ['xe_id', 'so_ghe', 'tang', 'ghi_chu', 'hang', 'cot'];

    protected function casts(): array
    {
        return [];
    }

    public function xe()
    {
        return $this->belongsTo(Xe::class, 'xe_id');
    }
}
