<?php

namespace App\Services;

use App\Repositories\DatVeRepository;
use App\Repositories\LichChayRepository;
use App\Repositories\OperationsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OperationsService
{
    public function __construct(private OperationsRepository $repo, private LichChayRepository $trips, private DatVeRepository $bookings) {}

    public function buses(string $q): array
    {
        return ['items' => $this->repo->buses($q)];
    }

    public function busForm(?int $id): array
    {
        return ['item' => $this->repo->bus($id)];
    }

    public function saveBus(array $d, ?int $id = null): void
    {
        DB::transaction(function () use ($d, $id) {
            $bus = $this->repo->bus($id, true);
            $change = ! $bus || $bus->so_ghe != (int) $d['so_ghe'] || $bus->so_tang != (int) $d['so_tang'] || $bus->mau_ghe !== $d['mau_ghe'];
            if ($change && $bus && $this->repo->busUsed($bus->id)) {
                $this->fail('Xe đã có lịch chạy. Giữ nguyên sơ đồ ghế; muốn dùng sơ đồ khác, hãy tạo xe khác.');
            }
            $d['is_active'] = (bool) ($d['is_active'] ?? false);
            $bus = $this->repo->saveBus($d, $bus);
            if ($change) {
                $cols = ['2-2' => 4, '1-1' => 2, '1-1-1' => 3][$d['mau_ghe']];
                $rows = [];
                $count = (int) $d['so_ghe'];
                $floors = (int) $d['so_tang'];
                for ($i = 0; $i < $count; $i++) {
                    $per = (int) ceil($count / $floors);
                    $floor = intdiv($i, $per) + 1;
                    $n = $i % $per;
                    $rows[] = ['so_ghe' => ($floor === 1 ? 'A' : 'B').str_pad($n + 1, 2, '0', STR_PAD_LEFT), 'tang' => $floor, 'hang' => intdiv($n, $cols) + 1, 'cot' => $n % $cols + 1];
                }$this->repo->seats($bus, $rows);
            }
        }, 3);
    }

    public function points(?int $route = null): array
    {
        return ['items' => $this->repo->points($route), 'routes' => $this->repo->routes()];
    }

    public function pointForm(?int $id): array
    {
        return ['item' => $id ? $this->repo->point($id) : null, 'routes' => $this->repo->routes()];
    }

    public function savePoint(array $d, ?int $id = null): void
    {
        DB::transaction(function () use ($d, $id) {
            foreach (['cho_don', 'cho_tra', 'is_active'] as $key) {
                $d[$key] = (bool) ($d[$key] ?? false);
            }
            if (! $d['cho_don'] && ! $d['cho_tra']) {
                $this->fail('Điểm phải cho phép đón hoặc trả khách.');
            }
            $this->repo->savePoint($d, $id);
        }, 3);
    }

    public function contacts(string $status): array
    {
        return ['items' => $this->repo->contacts($status)];
    }

    public function saveContact(int $id, array $d, int $actor): void
    {
        $this->repo->saveContact($id, $d + ['nguoi_xu_ly_id' => $actor]);
    }

    public function manifest(int $id): array
    {
        $items = $this->repo->manifest($id);
        $total = $items->sum(fn ($b) => $b->chiTiets->count());
        $boarded = $items->filter(fn ($b) => $b->ve?->da_soat_luc !== null)->sum(fn ($b) => $b->chiTiets->count());

        return ['trip' => $this->trips->find($id), 'items' => $items, 'totalPassengers' => $total, 'boardedPassengers' => $boarded, 'waitingPassengers' => $total - $boarded];
    }

    public function board(int $tripId, string $code, int $actor): void
    {
        abort_unless($this->repo->isStaff($actor), 403, 'Chỉ nhân viên được xác nhận lên xe.');
        $ticket = $this->repo->ticket($code);
        $b = $this->bookings->find($ticket->dat_ve_id);
        if ($b->lich_chay_id !== $tripId) {
            $this->fail('Vé không thuộc chuyến đang soát.');
        }
        DB::transaction(function () use ($tripId, $code, $actor, $b) {
            $trip = $this->trips->lock($tripId);
            $booking = $this->bookings->lock($b->id);
            $ticket = $this->repo->lockTicket($code);
            if (! in_array($booking->trang_thai, ['Paid', 'Issued'], true) || $trip->trang_thai === 'Cancelled') {
                $this->fail('Vé đã hủy hoặc chưa thanh toán, không được lên xe.');
            }
            if ($ticket->da_soat_luc) {
                $this->fail('Vé này đã được soát lúc '.$ticket->da_soat_luc->format('d/m/Y H:i:s').'.');
            }
            if (now()->lt($trip->khoi_hanh_at->copy()->subHours(2)) || ($trip->ket_thuc_at && now()->gt($trip->ket_thuc_at))) {
                $this->fail('Chỉ soát vé từ 2 giờ trước khởi hành đến khi chuyến kết thúc.');
            }
            $this->repo->checkTicket($ticket, $actor);
        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['operations' => $message]);
    }
}
