<?php

namespace App\Services;

use App\Models\DatVe;
use App\Repositories\OperationsRepository;
use Illuminate\Validation\ValidationException;

class BookingDetailsService
{
    public function __construct(private OperationsRepository $repo) {}

    public function apply(DatVe $b, array $data, array $ids): void
    {
        $trip = $b->lichChay;
        $points = $this->repo->routePoints($trip->tuyen_id);
        if ($points->isNotEmpty()) {
            $selected = [];
            $pointIds = array_unique(array_filter([(int) ($data['diem_don_id'] ?? 0), (int) ($data['diem_tra_id'] ?? 0)]));
            sort($pointIds);
            foreach ($pointIds as $id) {
                $selected[$id] = $this->repo->point($id, true);
            }
            $from = $selected[(int) ($data['diem_don_id'] ?? 0)] ?? null;
            $to = $selected[(int) ($data['diem_tra_id'] ?? 0)] ?? null;
            if (! $from || ! $to || $from->tuyen_id !== $trip->tuyen_id || $to->tuyen_id !== $trip->tuyen_id || ! $from->is_active || ! $to->is_active || ! $from->cho_don || ! $to->cho_tra || $from->thu_tu >= $to->thu_tu || $from->so_phut > $to->so_phut) {
                $this->fail('Chọn điểm đón và điểm trả hợp lệ theo đúng thứ tự trên tuyến.');
            }
            if ($trip->ket_thuc_at && $trip->khoi_hanh_at->copy()->addMinutes($to->so_phut)->gt($trip->ket_thuc_at)) {
                $this->fail('Giờ điểm trả vượt quá giờ đến dự kiến của chuyến. Vui lòng liên hệ nhà xe.');
            }
            $b->update(['diem_don_id' => $from->id, 'diem_tra_id' => $to->id, 'diem_don_text' => $from->ten.' — '.$from->dia_chi, 'diem_tra_text' => $to->ten.' — '.$to->dia_chi, 'gio_don' => $trip->khoi_hanh_at->copy()->addMinutes($from->so_phut), 'gio_tra' => $trip->khoi_hanh_at->copy()->addMinutes($to->so_phut)]);
        } else {
            $b->update(['diem_don_text' => $trip->tuyen->diem_di, 'diem_tra_text' => $trip->tuyen->diem_den, 'gio_don' => $trip->khoi_hanh_at, 'gio_tra' => $trip->ket_thuc_at]);
        }
        $passengers = $data['passengers'] ?? [];
        if ($passengers && (count($passengers) !== count($ids) || array_diff(array_map('intval', array_keys($passengers)), $ids))) {
            $this->fail('Thông tin hành khách phải khớp các ghế đã chọn.');
        }
        foreach ($b->chiTiets as $detail) {
            $person = $passengers[$detail->ghe_id] ?? ['name' => $b->nguoiDung->ho_ten, 'phone' => $b->nguoiDung->phone];
            $detail->update(['ten_hanh_khach' => $person['name'], 'sdt_hanh_khach' => $person['phone'] ?? null, 'ghi_chu' => $person['note'] ?? null]);
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['booking' => $message]);
    }
}
