<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['ho_ten' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:255'], 'phone' => ['nullable', 'regex:/^[0-9+ .()-]{8,20}$/'], 'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed']];
    }

    public function attributes(): array
    {
        return ['ho_ten' => 'họ tên', 'email' => 'email', 'password' => 'mật khẩu', 'phone' => 'số điện thoại', 'ghe_ids' => 'danh sách ghế', 'ngay_khoi_hanh' => 'ngày khởi hành', 'gio_khoi_hanh' => 'giờ khởi hành', 'gia_ve' => 'giá vé', 'noi_dung' => 'nội dung', 'diem_di' => 'điểm đi', 'diem_den' => 'điểm đến'];
    }
}
