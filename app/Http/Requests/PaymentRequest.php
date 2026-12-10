<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['dat_ve_id' => ['required', 'integer', 'min:1'], 'provider' => ['required', 'in:Momo,VNPAY,BankTransfer,Demo']];
    }

    public function attributes(): array
    {
        return ['ho_ten' => 'họ tên', 'email' => 'email', 'password' => 'mật khẩu', 'phone' => 'số điện thoại', 'ghe_ids' => 'danh sách ghế', 'ngay_khoi_hanh' => 'ngày khởi hành', 'gio_khoi_hanh' => 'giờ khởi hành', 'gia_ve' => 'giá vé', 'noi_dung' => 'nội dung', 'diem_di' => 'điểm đi', 'diem_den' => 'điểm đến'];
    }
}
