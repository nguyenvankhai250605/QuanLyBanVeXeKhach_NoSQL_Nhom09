<?php

namespace App\Services;

use App\Models\VnpayAttempt;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VnpayGateway
{
    public function configured(): bool
    {
        return trim((string) config('vnpay.tmn_code')) !== '' && trim((string) config('vnpay.hash_secret')) !== '';
    }

    public function checkoutUrl(VnpayAttempt $a, string $ip): string
    {
        if (! $this->configured()) {
            throw ValidationException::withMessages(['payment' => 'Chưa cấu hình VNPAY Sandbox. Vui lòng liên hệ quản trị viên.']);
        }
        $return = config('vnpay.return_url') ?: rtrim(config('app.url'), '/').'/payment/vnpay/return';
        if (! filter_var($return, FILTER_VALIDATE_URL) || ! in_array(parse_url($return, PHP_URL_SCHEME), ['http', 'https'])) {
            throw ValidationException::withMessages(['payment' => 'Địa chỉ quay về VNPAY chưa hợp lệ.']);
        }
        $params = [
            'vnp_Version' => '2.1.0', 'vnp_Command' => 'pay', 'vnp_TmnCode' => config('vnpay.tmn_code'),
            'vnp_Amount' => (string) ((int) $a->amount * 100), 'vnp_CurrCode' => 'VND', 'vnp_TxnRef' => $a->reference,
            'vnp_OrderInfo' => 'Thanh toan ve xe don '.$a->dat_ve_id, 'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn', 'vnp_ReturnUrl' => $return, 'vnp_IpAddr' => filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1',
            'vnp_CreateDate' => $a->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_ExpireDate' => $a->expires_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
        ];

        return 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html?'.$this->canonical($params).'&vnp_SecureHash='.$this->sign($params);
    }

    public function canonical(array $data): string
    {
        ksort($data, SORT_STRING);

        return http_build_query($data, '', '&', PHP_QUERY_RFC1738);
    }

    public function sign(array $data): string
    {
        return hash_hmac('sha512', $this->canonical($data), (string) config('vnpay.hash_secret'));
    }

    public function verified(array $query): ?array
    {
        if (! $this->configured()) {
            return null;
        }
        $data = [];
        foreach ($query as $key => $value) {
            if (str_starts_with((string) $key, 'vnp_')) {
                if (! is_string($value) || strlen($value) > 1000 || ! preg_match('/^vnp_[A-Za-z0-9_]+$/', $key)) {
                    return null;
                }
                $data[$key] = $value;
            }
        }
        $hash = $data['vnp_SecureHash'] ?? '';
        unset($data['vnp_SecureHash'],$data['vnp_SecureHashType']);
        if (! preg_match('/^[a-fA-F0-9]{128}$/', $hash) || ! hash_equals($this->sign($data), strtolower($hash))) {
            return null;
        }
        $validator = Validator::make($data, [
            'vnp_TmnCode' => ['required', 'string'], 'vnp_TxnRef' => ['required', 'regex:/^[A-Za-z0-9]{1,40}$/'],
            'vnp_Amount' => ['required', 'regex:/^[0-9]{1,14}$/'],
            'vnp_ResponseCode' => ['required', 'regex:/^[0-9]{2}$/'], 'vnp_TransactionStatus' => ['required', 'regex:/^[0-9]{2}$/'],
            'vnp_TransactionNo' => ['required', 'regex:/^[0-9]{1,15}$/'],
            'vnp_PayDate' => ['nullable', 'date_format:YmdHis'],
        ]);
        if ($validator->fails() || ! hash_equals((string) config('vnpay.tmn_code'), $data['vnp_TmnCode'])) {
            return null;
        }
        if (isset($data['vnp_CurrCode']) && $data['vnp_CurrCode'] !== 'VND') {
            return null;
        }

        return $data;
    }
}
