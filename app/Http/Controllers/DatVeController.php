<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingRequest;
use App\Http\Requests\PaymentRequest;
use App\Services\DatVeService;
use App\Services\VnpayService;
use Illuminate\Http\Request;

class DatVeController extends Controller
{
    public function __construct(private DatVeService $service) {}

    public function book(BookingRequest $r)
    {
        $b = $this->service->book($r->user(), $r->validated());

        return redirect()->route('payment', ['datVeId' => $b->id]);
    }

    public function payment(Request $r)
    {
        $d = $r->validate(['datVeId' => 'required|integer|min:1']);

        return view('payment.index', ['booking' => $this->service->owned((int) $d['datVeId'], $r->user()->id), 'customer' => $r->user()]);
    }

    public function pay(PaymentRequest $r)
    {
        if ($r->validated('provider') === 'VNPAY') {
            return redirect()->away(app(VnpayService::class)->start((int) $r->validated('dat_ve_id'), $r->user(), $r->ip()));
        }
        $b = $this->service->pay((int) $r->validated('dat_ve_id'), $r->user()->id, $r->validated());

        return redirect()->route('payment.success', ['datVeId' => $b->id]);
    }

    public function success(Request $r)
    {
        $d = $r->validate(['datVeId' => 'required|integer|min:1']);
        $b = $this->service->owned((int) $d['datVeId'], $r->user()->id);
        abort_unless(in_array($b->trang_thai, ['Paid', 'Issued'], true) && $b->ve, 404);

        return view('payment.success', ['booking' => $b, 'customer' => $r->user()]);
    }

    public function printTicket(Request $r, int $id)
    {
        $b = $this->service->owned($id, $r->user()->id);
        abort_unless(in_array($b->trang_thai, ['Paid', 'Issued'], true) && $b->ve, 404);

        return response()->view('ticket.print', ['booking' => $b])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $r)
    {
        $data = $r->validate(['status' => 'nullable|in:all,pending,paid,issued,cancelled']);
        $status = $data['status'] ?? 'all';

        return view('ticket.index', [
            'items' => $this->service->list($r->user()->id, $status),
            'counts' => $this->service->ticketCounts($r->user()->id),
            'selectedStatus' => $status,
        ]);
    }

    public function cancel(Request $r, int $id)
    {
        $this->service->cancel($id, $r->user()->id);

        return back()->with('success', 'Đã hủy vé và cập nhật lại chỗ ngồi.');
    }
}
