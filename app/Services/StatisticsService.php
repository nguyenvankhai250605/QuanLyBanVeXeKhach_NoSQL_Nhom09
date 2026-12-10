<?php

namespace App\Services;

use App\Repositories\StatisticsRepository;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class StatisticsService
{
    public function __construct(private StatisticsRepository $repo) {}

    public function report(array $d): array
    {
        $from = Carbon::parse($d['from'] ?? today()->startOfMonth()->toDateString())->startOfDay();
        $to = Carbon::parse($d['to'] ?? today()->toDateString())->endOfDay();
        if ($to->lt($from) || $from->diffInDays($to) > 366) {
            throw ValidationException::withMessages(['report' => 'Chọn khoảng thời gian hợp lệ, tối đa 366 ngày.']);
        }
        $payments = $this->repo->payments($from, $to);
        $refunds = $this->repo->refunds($from, $to);
        $trips = $this->repo->trips($from, $to);
        $days = [];
        foreach ($payments as $a) {
            $key = $a->paid_at->format('Y-m-d');
            $days[$key] ??= ['received' => 0, 'refunded' => 0];
            $days[$key]['received'] += (int) $a->amount;
        }
        foreach ($refunds as $r) {
            $key = $r->completed_at->format('Y-m-d');
            $days[$key] ??= ['received' => 0, 'refunded' => 0];
            $days[$key]['refunded'] += (int) $r->amount;
        }ksort($days);
        $routes = $trips->groupBy(fn ($t) => $t->tuyen->ten_tuyen)->map(fn ($items) => ['trips' => $items->count(), 'capacity' => $items->sum(fn ($t) => $t->xe->so_ghe), 'sold' => $items->sum('sold_seats')]);

        return compact('from', 'to', 'days', 'routes', 'trips') + ['received' => $payments->sum('amount'), 'refunded' => $refunds->sum('amount'), 'review' => $payments->where('status', 'Review')->sum('amount')];
    }
}
