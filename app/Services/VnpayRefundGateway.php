<?php

namespace App\Services;

use App\Models\VnpayRefund;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class VnpayRefundGateway
{
    private const FIELDS = ['vnp_ResponseId', 'vnp_Command', 'vnp_ResponseCode', 'vnp_Message', 'vnp_TmnCode', 'vnp_TxnRef', 'vnp_Amount', 'vnp_BankCode', 'vnp_PayDate', 'vnp_TransactionNo', 'vnp_TransactionType', 'vnp_TransactionStatus', 'vnp_OrderInfo'];

    public function send(VnpayRefund $refund, string $ip): array
    {
        $a = $refund->attempt;
        $data = [
            'vnp_RequestId' => $refund->request_id, 'vnp_Version' => '2.1.0', 'vnp_Command' => 'refund',
            'vnp_TmnCode' => (string) config('vnpay.tmn_code'), 'vnp_TransactionType' => '02',
            'vnp_TxnRef' => $a->reference, 'vnp_Amount' => (string) ((int) $refund->amount * 100),
            'vnp_TransactionNo' => $a->transaction_no,
            'vnp_TransactionDate' => $a->created_at->copy()->timezone('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_CreateBy' => 'admin'.$refund->created_by, 'vnp_CreateDate' => $refund->request_date,
            'vnp_IpAddr' => filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1',
            'vnp_OrderInfo' => substr('Hoan tien don '.$a->dat_ve_id.': '.Str::ascii($refund->reason), 0, 255),
        ];
        $data['vnp_SecureHash'] = hash_hmac('sha512', implode('|', $data), (string) config('vnpay.hash_secret'));
        // No retry: a transport failure cannot prove the refund was not accepted.
        try {
            $response = Http::acceptJson()->asJson()->connectTimeout(5)->timeout(12)->withoutRedirecting()
                ->post(VnpayQueryGateway::ENDPOINT, $data);
            if (! $response->successful() || strlen($response->body()) > 65536 || ! is_array($body = $response->json())) {
                return $this->unknown('Chưa nhận được phản hồi hợp lệ từ VNPay. Hãy tra cứu kết quả, không gửi lại yêu cầu.');
            }
        } catch (ConnectionException $e) {
            return $this->unknown('Chưa xác định kết quả do lỗi kết nối. VNPay có thể đã nhận yêu cầu; hãy tra cứu, không gửi lại.');
        }
        $code = $body['vnp_ResponseCode'] ?? '';
        $hint = is_string($code) && preg_match('/^[0-9]{2}$/', $code) ? ' (mã '.$code.')' : '';
        foreach (self::FIELDS as $field) {
            if (isset($body[$field]) && ((! is_string($body[$field]) && ! is_int($body[$field])) || strlen((string) $body[$field]) > 1000)) {
                return $this->unknown('Dữ liệu phản hồi VNPay không hợp lệ.');
            }
        }
        $hash = $body['vnp_SecureHash'] ?? '';
        $canonical = implode('|', array_map(fn ($k) => (string) ($body[$k] ?? ''), self::FIELDS));
        if (! is_string($hash) || ! preg_match('/^[a-fA-F0-9]{128}$/', $hash)
            || ! hash_equals(hash_hmac('sha512', $canonical, (string) config('vnpay.hash_secret')), strtolower($hash))) {
            return $this->unknown('Chưa xác minh được phản hồi hoàn tiền VNPay'.$hint.'. Cần kiểm tra quyền Refund hoặc cấu hình Merchant; không gửi lại khi chưa rõ kết quả.');
        }
        if (($body['vnp_Command'] ?? '') !== 'refund' || ($body['vnp_TmnCode'] ?? '') !== config('vnpay.tmn_code')
            || ($body['vnp_TxnRef'] ?? '') !== $a->reference || (string) ($body['vnp_TransactionType'] ?? '') !== '02'
            || ! preg_match('/^[0-9]{1,14}$/', (string) ($body['vnp_Amount'] ?? ''))
            || (int) $body['vnp_Amount'] !== (int) $refund->amount * 100 || ! preg_match('/^[0-9]{2}$/', (string) $code)) {
            return $this->unknown('Phản hồi VNPay không khớp yêu cầu hoàn tiền.');
        }
        if (Validator::make($body, ['vnp_ResponseId' => ['required', 'string', 'max:64'], 'vnp_TransactionNo' => ['nullable', 'regex:/^[0-9]{1,15}$/'], 'vnp_TransactionStatus' => ['nullable', 'regex:/^[0-9]{2}$/']])->fails()) {
            return $this->unknown('Dữ liệu giao dịch hoàn tiền không hợp lệ.');
        }
        $body = array_map(fn ($v) => is_scalar($v) ? (string) $v : $v, $body);
        if ($code !== '00') {
            // 94 means an earlier refund may still be processing, not a final rejection.
            $rejected = in_array($code, ['02', '03', '91', '93', '95', '97'], true);

            return ['status' => $rejected ? 'Rejected' : 'Unknown', 'message' => ($rejected ? 'VNPay từ chối yêu cầu' : 'Cần đối chiếu kết quả VNPay').' (mã '.$code.').', 'data' => $body];
        }

        return $this->outcome($body);
    }

    public function outcome(array $data): array
    {
        // Called only with an already verified Refund or QueryDR response.
        $status = $data['vnp_TransactionStatus'] ?? '';
        if (($data['vnp_TransactionType'] ?? '') !== '02') {
            return $this->unknown('VNPay mới trả thông tin thanh toán gốc, chưa xác nhận kết quả hoàn tiền.');
        }
        if ($status === '00' && preg_match('/^[0-9]{1,15}$/', $data['vnp_TransactionNo'] ?? '') && (int) $data['vnp_TransactionNo'] > 0) {
            return ['status' => 'Succeeded', 'message' => 'VNPay đã xác nhận hoàn tiền toàn bộ.', 'data' => $data];
        }
        if (in_array($status, ['02', '09'], true)) {
            return ['status' => 'Rejected', 'message' => 'VNPay xác nhận giao dịch hoàn tiền không thành công (trạng thái '.$status.').', 'data' => $data];
        }

        $message = match ($status) {
            '05' => 'VNPay đang xử lý yêu cầu hoàn tiền (trạng thái 05), chưa xác nhận hoàn tất.',
            '06' => 'VNPay đã gửi yêu cầu hoàn tiền sang ngân hàng (trạng thái 06), chưa xác nhận hoàn tất.',
            default => 'VNPay chưa xác nhận hoàn tất hoàn tiền (trạng thái '.($status ?: 'chưa có').').',
        };

        return ['status' => 'Processing', 'message' => $message.' Vui lòng tra cứu lại sau.', 'data' => $data];
    }

    private function unknown(string $message): array
    {
        return ['status' => 'Unknown', 'message' => $message, 'data' => []];
    }
}
