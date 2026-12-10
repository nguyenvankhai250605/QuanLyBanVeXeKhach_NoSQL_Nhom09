<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['diem_don_id' => 'nullable|integer|min:1', 'diem_tra_id' => 'nullable|integer|min:1', 'passengers' => 'sometimes|array|min:1|max:10', 'passengers.*.name' => 'required|string|max:100', 'passengers.*.phone' => ['nullable', 'string', 'regex:/^[0-9+(). \-]{8,20}$/'], 'passengers.*.note' => 'nullable|string|max:255', 'lich_chay_id' => ['required', 'integer', 'min:1'], 'ghe_ids' => ['required', 'array', 'min:1', 'max:10'], 'ghe_ids.*' => ['required', 'integer', 'min:1', 'distinct']];
    }

    public function attributes(): array
    {
        return ['ho_ten' => 'họ tên', 'email' => 'email', 'password' => 'mật khẩu', 'phone' => 'số điện thoại', 'ghe_ids' => 'danh sách ghế', 'ngay_khoi_hanh' => 'ngày khởi hành', 'gio_khoi_hanh' => 'giờ khởi hành', 'gia_ve' => 'giá vé', 'noi_dung' => 'nội dung', 'diem_di' => 'điểm đi', 'diem_den' => 'điểm đến'];
    }
}
