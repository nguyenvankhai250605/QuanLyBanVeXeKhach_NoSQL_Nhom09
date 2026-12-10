<?php

namespace App\Repositories;

use App\Models\Xe;

class XeRepository
{
    public function lock(int $id): Xe
    {
        return Xe::lockForUpdate()->findOrFail($id);
    }

    public function active()
    {
        return Xe::where('is_active', true)->get();
    }

    public function find(int $id): Xe
    {
        return Xe::findOrFail($id);
    }
}
