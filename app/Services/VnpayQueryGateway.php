<?php

namespace App\Services;

use App\Models\VnpayAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class VnpayQueryGateway
{
    public const ENDPOINT = 'https://sandbox.vnpayment.vn/merchant_webapi/api/transaction';

    private const RESPONSE_FIELDS = ['vnp_ResponseId', 'vnp_Command', 'vnp_ResponseCode', 'vnp_Message', 'vnp_TmnCode', 'vnp_TxnRef', 'vnp_Amount', 'vnp_BankCode', 'vnp_PayDate', 'vnp_TransactionNo', 'vnp_TransactionType', 'vnp_TransactionStatus', 'vnp_OrderInfo', 'vnp_PromotionCode', 'vnp_PromotionAmount'];

    public function query(VnpayAttempt $attempt, string $ip, bool $refund = false, ?string $refundNumber = null): array
    {
        if (! app(VnpayGateway::class)->configured()) {
            $this->fail('Chưa cấu hình thông tin Merchant VNPay.');
        }
        // Use exactly the CreateDate sent by checkoutUrl, including for older attempts.
        $request = [
            'vnp_RequestId' => bin2hex(random_bytes(16)),
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'querydr',
            'vnp_TmnCode' => (string) config('vnpay.tmn_code'),
            'vnp_TxnRef' => $attempt->reference,
            'vnp_TransactionDate' => $attempt->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_CreateDate' => now()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_IpAddr' => filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1',
            'vnp_OrderInfo' => 'Kiem tra thanh toan ve xe don '.$attempt->dat_ve_id,
        ];
        $request['vnp_SecureHash'] = hash_hmac('sha512', implode('|', $request), (string) config('vnpay.hash_secret'));
        if ($refundNumber) {
            $request['vnp_TransactionNo'] = $refundNumber;
        }
        try {
            $response = Http::acceptJson()->asJson()->connectTimeout(5)->timeout(12)
                ->withoutRedirecting()->post(self::ENDPOINT, $request);
        } catch (ConnectionException $e) {
            $this->fail('Chưa kết nối được API VNPay. Kiểm tra Internet và cấu hình HTTPS của PHP, rồi thử lại sau. Đơn chưa được đổi trạng thái.');
        }
        if (! $response->successful() || strlen($response->body()) > 65536) {
            $this->fail('API VNPay chưa trả kết quả hợp lệ. Vui lòng thử lại sau. Đơn chưa được đổi trạng thái.');
        }
        $data = $response->json();
        if (! is_array($data)) {
            $this->fail('API VNPay trả dữ liệu không hợp lệ. Đơn chưa được đổi trạng thái.');
        }
        // API-level errors may omit the signed transaction fields; never apply them to a booking.
        $code = $data['vnp_ResponseCode'] ?? null;
        if (is_string($code) && preg_match('/^[0-9]{2}$/', $code) && $code !== '00') {
            \Illuminate\Support\Facades\Log::channel('single')->warning('VNPAY_QUERY_ERROR', [
                'booking_id' => $attempt->dat_ve_id,
                'code' => $code,
                'message' => is_string($data['vnp_Message'] ?? null)
                    ? substr($data['vnp_Message'], 0, 500)
                    : 'Khong co thong bao',
                'merchant' => $request['vnp_TmnCode'],
                'reference' => $request['vnp_TxnRef'],
                'transaction_date' => $request['vnp_TransactionDate'],
                'query_date' => $request['vnp_CreateDate'],
                'ip' => $request['vnp_IpAddr'],
            ]);
            $message = match ($code) {
                '91' => 'VNPay chưa tìm thấy giao dịch. Nếu vừa thanh toán, hãy đợi rồi kiểm tra lại.',
                '94' => 'VNPay giới hạn truy vấn liên tiếp. Hãy đợi ít nhất 60 giây.',
                '02' => 'VNPay từ chối mã Merchant. Cần kiểm tra TMN Code hoặc quyền truy vấn.',
                '97' => 'VNPay từ chối chữ ký yêu cầu. Cần kiểm tra bộ TMN Code và Hash Secret đang dùng.',
                default => 'VNPay chưa xử lý được yêu cầu truy vấn (mã '.$code.').',
            };
            $this->fail($message.' Đơn chưa được đổi trạng thái; không thanh toán lại khi chưa rõ kết quả.');
        }
        foreach (self::RESPONSE_FIELDS as $field) {
            if (isset($data[$field]) && (! is_string($data[$field]) && ! is_int($data[$field]))) {
                $this->fail('Dữ liệu xác nhận VNPay không hợp lệ.');
            }
            if (strlen((string) ($data[$field] ?? '')) > 1000) {
                $this->fail('Dữ liệu xác nhận VNPay không hợp lệ.');
            }
        }
        $hash = $data['vnp_SecureHash'] ?? null;
        $canonical = implode('|', array_map(fn ($key) => (string) ($data[$key] ?? ''), self::RESPONSE_FIELDS));
        if (! is_string($hash) || ! preg_match('/^[a-fA-F0-9]{128}$/', $hash)
            || ! hash_equals(hash_hmac('sha512', $canonical, (string) config('vnpay.hash_secret')), strtolower($hash))) {
            $this->fail('Không xác minh được chữ ký kết quả VNPay. Đơn chưa được đổi trạng thái.');
        }
        $validator = Validator::make($data, [
            'vnp_ResponseId' => ['required', 'string', 'max:32'],
            'vnp_ResponseCode' => ['required', 'in:00'],
            'vnp_Amount' => ['required', 'regex:/^[0-9]{1,14}$/'],
            'vnp_TransactionNo' => ['required', 'regex:/^[0-9]{1,15}$/'],
            'vnp_TransactionType' => ['required', $refund ? 'in:01,02' : 'in:01'],
            'vnp_TransactionStatus' => ['required', 'regex:/^[0-9]{2}$/'],
            'vnp_PayDate' => ['nullable', 'date_format:YmdHis'],
        ]);
        if ($validator->fails() || ($data['vnp_Command'] ?? '') !== 'querydr'
            || ($data['vnp_TmnCode'] ?? '') !== config('vnpay.tmn_code')
            || ($data['vnp_TxnRef'] ?? '') !== $attempt->reference
            || (int) ($data['vnp_Amount'] ?? 0) !== (int) $attempt->amount * 100) {
            $this->fail('Kết quả VNPay không khớp giao dịch, số tiền hoặc loại thanh toán. Đơn chưa được đổi trạng thái.');
        }

        // Normalize only after verifying the original pipe-delimited response signature.
        return array_map(fn ($value) => is_scalar($value) ? (string) $value : $value, $data);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
