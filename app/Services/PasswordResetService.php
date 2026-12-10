<?php

namespace App\Services;

use App\Models\NguoiDung;
use App\Repositories\NguoiDungRepository;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordResetService
{
    public function __construct(private NguoiDungRepository $users) {}

    public static function generateCode(): string
    {
        return implode('-', str_split(strtoupper(bin2hex(random_bytes(16))), 4));
    }

    public static function hashCode(string $code): string
    {
        return Hash::make(self::normalize($code));
    }

    private static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[-\s]+/', '', $code));
    }

    public function reset(array $data): string
    {
        return DB::transaction(function () use ($data) {
            $user = $this->users->lockByEmail($data['email']);
            if (! $user || ! $user->is_active || ! $user->recovery_code_hash || ! Hash::check(self::normalize($data['recovery_code']), $user->recovery_code_hash)) {
                throw ValidationException::withMessages(['recovery_code' => 'Email hoặc mã khôi phục không đúng. Mã có thể đã được sử dụng hoặc thay thế.']);
            }
            $code = self::generateCode();
            $this->users->update($user, ['password' => $data['password'], 'recovery_code_hash' => self::hashCode($code)]);
            $user->setRememberToken(Str::random(60));
            $user->save();
            event(new PasswordReset($user));
            app(ActivityService::class)->record('PASSWORD_RESET', '', $user->id);

            return $code;
        }, 3);
    }

    public function regenerate(NguoiDung $user, string $password): string
    {
        return DB::transaction(function () use ($user, $password) {
            $current = $this->users->lock($user->id);
            if (! $current->is_active || ! Hash::check($password, $current->password)) {
                throw ValidationException::withMessages(['current_password' => 'Mật khẩu hiện tại không đúng.']);
            }
            $code = self::generateCode();
            $this->users->update($current, ['recovery_code_hash' => self::hashCode($code)]);

            return $code;
        }, 3);
    }
}
