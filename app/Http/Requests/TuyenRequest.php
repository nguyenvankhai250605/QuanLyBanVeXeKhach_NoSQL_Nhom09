<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TuyenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'Admin';
    }

    public function rules(): array
    {
        return ['diem_di' => ['required', 'string', 'max:100'], 'diem_den' => ['required', 'string', 'max:100'], 'khoang_cach_km' => ['nullable', 'integer', 'min:1', 'max:10000'], 'thoi_gian_du_kien_ph' => ['nullable', 'integer', 'min:1', 'max:10080'], 'is_active' => ['nullable', 'boolean'], 'create_reverse' => $this->isMethod('POST') ? ['nullable', 'boolean'] : ['prohibited']];
    }

    public function attributes(): array
    {
        return ['ho_ten' => 'họ tên', 'email' => 'email', 'password' => 'mật khẩu', 'phone' => 'số điện thoại', 'ghe_ids' => 'danh sách ghế', 'ngay_khoi_hanh' => 'ngày khởi hành', 'gio_khoi_hanh' => 'giờ khởi hành', 'gia_ve' => 'giá vé', 'noi_dung' => 'nội dung', 'diem_di' => 'điểm đi', 'diem_den' => 'điểm đến'];
    }
}
