<?php

namespace App\Repositories;

use App\Models\DatVe;
use App\Models\ThanhToan;
use App\Models\Tuyen;
use App\Models\Xe;

class BaoCaoRepository
{
    public function dashboard(): array
    {
        return ['revenueToday' => ThanhToan::where('trang_thai', 'Success')->whereDate('created_at', today())->sum('so_tien'),
            'newBookings' => DatVe::whereDate('created_at', today())->count(),
            'pendingToday' => DatVe::where('trang_thai', 'Pending')->whereDate('created_at', today())->count(),
            'activeRoutes' => Tuyen::where('is_active', true)->count(), 'activeBuses' => Xe::where('is_active', true)->count(),
            'recent' => DatVe::with(['nguoiDung', 'lichChay.tuyen'])->latest()->take(10)->get()];
    }
}
