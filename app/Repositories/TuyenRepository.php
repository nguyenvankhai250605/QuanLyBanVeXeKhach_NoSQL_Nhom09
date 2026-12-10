<?php

namespace App\Repositories;

use App\Models\Tuyen;

class TuyenRepository
{
    public function search(string $q)
    {
        return Tuyen::when($q, fn ($b) => $b->where(fn ($x) => $x->where('diem_di', 'like', "%$q%")->orWhere('diem_den', 'like', "%$q%")))->orderBy('id')->paginate(10)->withQueryString();
    }

    public function active()
    {
        return Tuyen::where('is_active', true)->orderBy('diem_di')->get();
    }

    public function find(int $id): Tuyen
    {
        return Tuyen::findOrFail($id);
    }

    public function duplicate(array $d, ?int $id): bool
    {
        return Tuyen::where('diem_di', $d['diem_di'])->where('diem_den', $d['diem_den'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists();
    }

    public function save(array $d, ?int $id): Tuyen
    {
        if ($id) {
            $t = $this->find($id);
            $t->update($d);

            return $t;
        }

        return Tuyen::create($d);
    }

    public function ensureReverse(array $data): Tuyen
    {
        return Tuyen::firstOrCreate(
            ['diem_di' => $data['diem_den'], 'diem_den' => $data['diem_di']],
            [
                'khoang_cach_km' => $data['khoang_cach_km'] ?? null,
                'thoi_gian_du_kien_ph' => $data['thoi_gian_du_kien_ph'] ?? null,
                'is_active' => $data['is_active'],
            ]
        );
    }

    public function used(int $id): bool
    {
        return $this->find($id)->lichChays()->exists();
    }

    public function delete(int $id): void
    {
        $this->find($id)->delete();
    }
}
