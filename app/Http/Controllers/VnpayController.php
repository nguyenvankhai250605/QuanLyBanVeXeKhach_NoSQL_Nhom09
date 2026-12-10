<?php

namespace App\Http\Controllers;

use App\Repositories\VnpayRepository;
use App\Services\DatVeService;
use App\Services\VnpayService;
use Illuminate\Http\Request;

class VnpayController extends Controller
{
    public function __construct(private VnpayService $service) {}

    public function ipn(Request $r)
    {
        try {
            $result = $this->service->ipn($this->signedQuery($r));
        } catch (\Throwable $e) {
            report($e);
            $result = ['RspCode' => '99', 'Message' => 'Processing error'];
        }

        return response()->json($result)->header('Cache-Control', 'no-store');
    }

    public function returned(Request $r)
    {
        return response()->view('payment.vnpay-return', $this->service->returned($this->signedQuery($r), $r->user()->id))->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
    }

    public function status(Request $r, int $id)
    {
        return response()->json($this->service->status($id, $r->user()->id))->header('Cache-Control', 'no-store');
    }

    public function check(Request $r, int $id)
    {
        $booking = app(DatVeService::class)->owned($id, $r->user()->id);

        return response()->view('payment.vnpay-return', ['booking' => $booking, 'returnCode' => ''])->header('Cache-Control', 'no-store, private');
    }

    public function query(Request $r, int $id)
    {
        $result = $this->service->reconcile($id, $r->user()->id, $r->server('SERVER_ADDR', '127.0.0.1'));
        if ($r->expectsJson()) {
            return response()->json($result)->header('Cache-Control', 'no-store');
        }

        return redirect()->to($result['success_url'] ?? route('vnpay.check', $id))
            ->with('success', $result['message'] ?? 'Đã kiểm tra kết quả VNPay.');
    }

    private function signedQuery(Request $r): array
    {
        // Preserve empty strings exactly; Laravel's input normalizer can turn them into null.
        parse_str((string) $r->server('QUERY_STRING', ''), $query);

        return $query;
    }

    public function admin(VnpayRepository $repository)
    {
        return view('admin.vnpay', ['items' => $repository->adminList()]);
    }
}
