<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class NguoiDung extends Authenticatable
{
    use Notifiable;

    protected $table = 'nguoi_dung';

    protected $attributes = ['role' => 'Guest', 'is_active' => true];

    protected $fillable = ['ho_ten', 'email', 'phone', 'password', 'role', 'is_active', 'recovery_code_hash'];

    protected $hidden = ['password', 'remember_token', 'recovery_code_hash'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function datVes()
    {
        return $this->hasMany(DatVe::class, 'nguoi_dung_id');
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['Staff', 'Admin'], true);
    }
}
