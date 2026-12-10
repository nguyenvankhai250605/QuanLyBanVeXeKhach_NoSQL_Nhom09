<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResetPasswordRequest;
use App\Services\PasswordResetService;
use Illuminate\Http\Request;

class PasswordResetController extends Controller
{
    public function __construct(private PasswordResetService $service) {}

    public function forgot()
    {
        return view('account.forgot-password');
    }

    public function update(ResetPasswordRequest $r)
    {
        $code = $this->service->reset($r->validated());
        $r->session()->regenerate();

        return redirect()->route('recovery.show')->with('new_recovery_code', $code)->with('recovery_message', 'Đã đổi mật khẩu thành công. Mã cũ đã hết hiệu lực, hãy lưu mã mới bên dưới.');
    }

    public function show(Request $r)
    {
        $code = $r->session()->pull('new_recovery_code');
        if (! $code) {
            return redirect()->route($r->user() ? 'profile' : 'login');
        }

        return response()->view('account.recovery-code', ['code' => $code, 'message' => $r->session()->pull('recovery_message')])->header('Cache-Control', 'no-store, private')->header('Pragma', 'no-cache');
    }

    public function regenerate(Request $r)
    {
        $data = $r->validate(['current_password' => ['required', 'string', 'max:255']]);
        $code = $this->service->regenerate($r->user(), $data['current_password']);

        return redirect()->route('recovery.show')->with('new_recovery_code', $code)->with('recovery_message', 'Đã cấp mã khôi phục mới. Mã trước đó không còn sử dụng được.');
    }
}
