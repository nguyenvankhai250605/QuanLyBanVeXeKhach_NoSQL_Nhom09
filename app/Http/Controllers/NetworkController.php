<?php

namespace App\Http\Controllers;

use App\Services\GraphNetworkService;
use Illuminate\Http\Request;

class NetworkController extends Controller
{
    public function index(Request $request, GraphNetworkService $service)
    {
        $filters = $request->validate(['from' => 'nullable|string|max:100', 'to' => 'nullable|string|max:100',
            'date' => 'nullable|date_format:Y-m-d|after_or_equal:today', 'transfers' => 'nullable|integer|between:0,1']);
        if (isset($filters['transfers'])) $filters['transfers'] = (int) $filters['transfers'];
        return view('network.index', $service->suggestions($filters) + ['filters' => $filters]);
    }

    public function admin(GraphNetworkService $service)
    {
        return view('admin.network', $service->admin());
    }

    public function sync(GraphNetworkService $service)
    {
        try {
            $result = $service->sync();
            app(\App\Services\ActivityService::class)->record('SYNC_NETWORK');
            return back()->with('success', 'Đã đồng bộ '.$result['routes'].' tuyến vào ArangoDB.');
        } catch (\Throwable $e) {
            return back()->withErrors(['network' => 'Chưa đồng bộ được mạng lưới. Kiểm tra kết nối ArangoDB rồi thử lại.']);
        }
    }
}
