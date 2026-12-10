<?php

namespace App\Repositories;

use App\Models\LienHe;

class LienHeRepository
{
    public function create(array $d): void
    {
        LienHe::create($d);
    }
}
