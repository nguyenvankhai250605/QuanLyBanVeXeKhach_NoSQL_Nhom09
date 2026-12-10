<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LichChayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'Admin';
    }

    public function rules(): array
    {
        return ['ket_thuc_at' => ['nullable', 'date_format:Y-m-d\TH:i'], 'tuyen_id' => ['required', 'integer', 'min:1'], 'xe_id' => ['required', 'integer', 'min:1'], 'ngay_khoi_hanh' => ['required', 'date_format:Y-m-d'], 'gio_khoi_hanh' => ['required', 'date_format:H:i'], 'gia_ve' => ['required', 'integer', 'min:1000', 'max:999999999'], 'trang_thai' => ['required', 'in:Open,Closed,Cancelled']];
    }

    public function attributes(): array
    {
        return ['ho_ten' => 'họ tên', 'email' => 'email', 'password' => 'mật khẩu', 'phone' => 'số điện thoại', 'ghe_ids' => 'danh sách ghế', 'ngay_khoi_hanh' => 'ngày khởi hành', 'gio_khoi_hanh' => 'giờ khởi hành', 'gia_ve' => 'giá vé', 'noi_dung' => 'nội dung', 'diem_di' => 'điểm đi', 'diem_den' => 'điểm đến'];
    }
}
