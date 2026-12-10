<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Repositories\NguoiDungRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TaiKhoanService
{
    public function __construct(private NguoiDungRepository $users) {}

    public function login(array $d): NguoiDung
    {
        $u = $this->users->byEmail(strtolower(trim($d['email'])));
        if (! $u || ! Hash::check($d['password'], $u->password)) {
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng.']);
        }
        if (! $u->is_active) {
            throw ValidationException::withMessages(['email' => 'Tài khoản đã bị khóa.']);
        }
        Auth::login($u);

        return $u;
    }

    public function register(array $d): string
    {
        $d['email'] = strtolower(trim($d['email']));
        $this->unique($d['email']);
        $code = PasswordResetService::generateCode();
        $this->users->create(['recovery_code_hash' => PasswordResetService::hashCode($code), 'ho_ten' => $d['ho_ten'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'password' => $d['password'], 'role' => 'Guest', 'is_active' => true]);

        return $code;
    }

    public function update(NguoiDung $u, array $d): void
    {
        $d['email'] = strtolower(trim($d['email']));
        $this->unique($d['email'], $u->id);
        $this->users->update($u, $d);
    }

    private function unique(string $email, ?int $id = null): void
    {
        $u = $this->users->byEmail($email);
        if ($u && $u->id !== $id) {
            throw ValidationException::withMessages(['email' => 'Email này đã được sử dụng.']);
        }
    }
}
