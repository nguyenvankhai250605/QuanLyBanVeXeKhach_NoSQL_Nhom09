<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SearchTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['bus_type' => 'nullable|string|max:32', 'min_price' => 'nullable|integer|min:0|max:999999999', 'max_price' => 'nullable|integer|min:0|max:999999999', 'time_from' => 'nullable|date_format:H:i', 'time_to' => 'nullable|date_format:H:i', 'from' => ['nullable', 'string', 'max:100'], 'to' => ['nullable', 'string', 'max:100'], 'date' => ['nullable', 'date_format:Y-m-d']];
    }

    public function attributes(): array
    {
        return ['ho_ten' => 'họ tên', 'email' => 'email', 'password' => 'mật khẩu', 'phone' => 'số điện thoại', 'ghe_ids' => 'danh sách ghế', 'ngay_khoi_hanh' => 'ngày khởi hành', 'gio_khoi_hanh' => 'giờ khởi hành', 'gia_ve' => 'giá vé', 'noi_dung' => 'nội dung', 'diem_di' => 'điểm đi', 'diem_den' => 'điểm đến'];
    }
}
