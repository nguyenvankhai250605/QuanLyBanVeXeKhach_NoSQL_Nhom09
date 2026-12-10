<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'Admin';
    }

    protected function prepareForValidation(): void
    {
        $values = [];
        if (is_string($this->input('email'))) {
            $values['email'] = strtolower(trim($this->input('email')));
        }
        if (is_string($this->input('ho_ten'))) {
            $values['ho_ten'] = trim($this->input('ho_ten'));
        }
        $this->merge($values);
    }

    public function rules(): array
    {
        return [
            'ho_ten' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:nguoi_dung,email'],
            'phone' => ['nullable', 'regex:/^[0-9+ .()-]{8,20}$/'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
            'role' => ['prohibited'],
            'is_active' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return ['ho_ten' => 'họ tên', 'email' => 'email', 'phone' => 'số điện thoại', 'password' => 'mật khẩu', 'role' => 'vai trò', 'is_active' => 'trạng thái'];
    }
}
