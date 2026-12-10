<?php

namespace App\Services;

use App\Repositories\GheRepository;
use App\Repositories\HoldRepository;
use App\Repositories\LichChayRepository;
use Illuminate\Support\Facades\DB;

class HoldService
{
    public function __construct(private HoldRepository $holds, private LichChayRepository $trips, private GheRepository $seats) {}

    public function releaseTrip(int $tripId): int
    {
        return DB::transaction(function () use ($tripId) {
            $this->trips->lock($tripId);
            $n = 0;
            foreach ($this->holds->expired($tripId) as $b) {
                $this->holds->cancel($b);
                $this->seats->release($b->id);
                $n++;
            }

return $n;
        }, 3);
    }

    public function releaseAll(): int
    {
        $n = 0;
        foreach ($this->holds->tripIds() as $id) {
            $n += $this->releaseTrip($id);
        }

return $n;
    }
}
