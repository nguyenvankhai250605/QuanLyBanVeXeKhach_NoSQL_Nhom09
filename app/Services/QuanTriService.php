<?php

namespace App\Services;

use App\Repositories\BaoCaoRepository;
use App\Repositories\NguoiDungRepository;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class QuanTriService
{
    public function __construct(private NguoiDungRepository $users, private BaoCaoRepository $reports) {}

    public function dashboard(): array
    {
        return $this->reports->dashboard();
    }

    public function users(string $q, string $role = '')
    {
        return $this->users->search($q, $role);
    }

    public function createStaff(array $data): \App\Models\NguoiDung
    {
        $email = strtolower(trim($data['email']));
        if ($this->users->byEmail($email)) {
            throw ValidationException::withMessages(['email' => 'Email này đã được sử dụng.']);
        }
        try {
            return $this->users->create([
                'ho_ten' => trim($data['ho_ten']),
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role' => 'Staff',
                'is_active' => true,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['email' => 'Email này đã được sử dụng.']);
        }
    }

    public function toggle(int $id, int $current): void
    {
        if ($id === $current) {
            $this->fail('Không thể tự khóa tài khoản đang đăng nhập.');
        }$u = $this->users->find($id);
        $this->users->update($u, ['is_active' => ! $u->is_active]);
    }

    public function role(int $id, int $current, string $role): void
    {
        if (! in_array($role, ['Admin', 'Staff', 'Guest'], true)) {
            $this->fail('Vai trò không hợp lệ.');
        }if ($id === $current && $role !== 'Admin') {
            $this->fail('Không thể tự hạ quyền quản trị của chính mình.');
        }$this->users->update($this->users->find($id), ['role' => $role]);
    }

    private function fail(string $m): never
    {
        throw ValidationException::withMessages(['tai_khoan' => $m]);
    }
}
