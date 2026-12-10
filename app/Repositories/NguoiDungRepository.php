<?php

namespace App\Repositories;

use App\Models\NguoiDung;

class NguoiDungRepository
{
    public function byEmail(string $email): ?NguoiDung
    {
        return NguoiDung::where('email', $email)->first();
    }

    public function lockByEmail(string $email): ?NguoiDung
    {
        return NguoiDung::where('email', $email)->lockForUpdate()->first();
    }

    public function lock(int $id): NguoiDung
    {
        return NguoiDung::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    public function find(int $id): NguoiDung
    {
        return NguoiDung::findOrFail($id);
    }

    public function create(array $data): NguoiDung
    {
        return NguoiDung::create($data);
    }

    public function update(NguoiDung $user, array $data): NguoiDung
    {
        $user->update($data);

        return $user;
    }

    public function search(string $q, string $role = '')
    {
        return NguoiDung::when($q, fn ($b) => $b->where(fn ($x) => $x->where('ho_ten', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))->when($role !== '', fn ($b) => $b->where('role', $role))->orderByDesc('id')->paginate(10)->withQueryString();
    }
}
