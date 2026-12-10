<?php

namespace App\Http\Controllers;

use App\Repositories\VnpayRefundRepository;
use App\Services\VnpayRefundService;
use Illuminate\Http\Request;

class VnpayRefundController extends Controller
{
    public function show(int $id, VnpayRefundRepository $repository)
    {
        $attempt = $repository->detail($id);

        return view('admin.vnpay-detail', ['attempt' => $attempt]);
    }

    public function update(Request $r, int $id, VnpayRefundService $service)
    {
        $data = $r->validate(['case_status' => 'prohibited', 'admin_note' => 'nullable|string|max:2000']);
        $service->saveNote($id, $r->user(), $data['admin_note'] ?? null);

        return back()->with('success', 'Đã lưu ghi chú.');
    }

    public function send(Request $r, int $id, VnpayRefundService $service)
    {
        $data = $r->validate(['reason' => 'required|string|min:5|max:180']);
        $refund = $service->send($id, $r->user(), $data['reason'], $r->server('SERVER_ADDR', '127.0.0.1'));

        return redirect()->route('admin.vnpay.show', $id)->with($refund->status === 'Succeeded' ? 'success' : 'notice', $refund->last_message);
    }

    public function check(Request $r, int $id, VnpayRefundService $service)
    {
        $refund = $service->check($id, $r->user(), $r->server('SERVER_ADDR', '127.0.0.1'));

        return redirect()->route('admin.vnpay.show', $id)->with($refund->status === 'Succeeded' ? 'success' : 'notice', $refund->last_message);
    }
}
