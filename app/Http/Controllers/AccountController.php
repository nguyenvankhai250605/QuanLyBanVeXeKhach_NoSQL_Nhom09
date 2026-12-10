<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\ProfileRequest;
use App\Http\Requests\RegisterRequest;
use App\Services\TaiKhoanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountController extends Controller
{
    public function __construct(private TaiKhoanService $service) {}

    public function login()
    {
        return view('account.login');
    }

    public function doLogin(LoginRequest $r)
    {
        $user = $this->service->login($r->validated());
        $r->session()->regenerate();
        app(\App\Services\ActivityService::class)->record('LOGIN', '', $user->id);

        $destination = match ($user->role) {
            'Admin' => route('admin.dashboard'),
            'Staff' => route('lichchay.index'),
            default => route('home'),
        };

        return redirect()->intended($destination)->with('success', 'Đăng nhập thành công.');
    }

    public function register()
    {
        return view('account.register');
    }

    public function doRegister(RegisterRequest $r)
    {
        $code = $this->service->register($r->validated());

        return redirect()->route('recovery.show')->with('new_recovery_code', $code)->with('recovery_message', 'Đăng ký thành công. Hãy lưu mã khôi phục trước khi đăng nhập.');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function profile(Request $r)
    {
        return view('account.profile', ['user' => $r->user()]);
    }

    public function updateProfile(ProfileRequest $r)
    {
        $this->service->update($r->user(), $r->validated());

        return back()->with('success', 'Đã cập nhật hồ sơ.');
    }
}
