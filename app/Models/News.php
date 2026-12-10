<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    protected $table = 'news';

    protected $fillable = ['title', 'subtitle', 'image_url', 'content'];

    protected function casts(): array
    {
        return [];
    }
}
