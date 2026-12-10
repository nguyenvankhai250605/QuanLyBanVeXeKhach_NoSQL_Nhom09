<?php

namespace App\Http\Controllers;

use App\Http\Requests\BusRequest;
use App\Http\Requests\StopRequest;
use App\Http\Requests\TripFilterRequest;
use App\Services\OperationsService;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function __construct(private OperationsService $service) {}

    public function buses(Request $r)
    {
        return view('operations.buses', $this->service->buses(substr((string) $r->query('q', ''), 0, 100)));
    }

    public function createBus()
    {
        return view('operations.bus-form', $this->service->busForm(null));
    }

    public function editBus(int $id)
    {
        return view('operations.bus-form', $this->service->busForm($id));
    }

    public function storeBus(BusRequest $r)
    {
        $this->service->saveBus($r->validated());

        return redirect()->route('admin.buses')->with('success', 'Đã thêm xe và sơ đồ ghế.');
    }

    public function updateBus(BusRequest $r, int $id)
    {
        $this->service->saveBus($r->validated(), $id);

        return redirect()->route('admin.buses')->with('success', 'Đã cập nhật xe.');
    }

    public function points(Request $r)
    {
        $d = $r->validate(['tuyen' => 'nullable|integer|min:1']);

        return view('operations.points', $this->service->points(isset($d['tuyen']) ? (int) $d['tuyen'] : null));
    }

    public function createPoint()
    {
        return view('operations.point-form', $this->service->pointForm(null));
    }

    public function editPoint(int $id)
    {
        return view('operations.point-form', $this->service->pointForm($id));
    }

    public function storePoint(StopRequest $r)
    {
        $this->service->savePoint($r->validated());

        return redirect()->route('admin.points')->with('success', 'Đã thêm điểm đón trả.');
    }

    public function updatePoint(StopRequest $r, int $id)
    {
        $this->service->savePoint($r->validated(), $id);

        return redirect()->route('admin.points')->with('success', 'Đã cập nhật điểm đón trả.');
    }

    public function contacts(Request $r)
    {
        $d = $r->validate(['status' => 'nullable|in:New,Processing,Done']);

        return view('operations.contacts', $this->service->contacts($d['status'] ?? ''));
    }

    public function updateContact(Request $r, int $id)
    {
        $d = $r->validate(['trang_thai_xu_ly' => 'required|in:New,Processing,Done', 'ghi_chu' => 'nullable|string|max:2000']);
        $this->service->saveContact($id, $d, $r->user()->id);

        return back()->with('success', 'Đã cập nhật yêu cầu liên hệ.');
    }

    public function manifest(TripFilterRequest $r, int $id)
    {
        return view('operations.manifest', $this->service->manifest($id) + ['listingQuery' => $r->context(), 'canBoard' => $r->user()->role === 'Staff']);
    }

    public function board(Request $r, int $id)
    {
        $d = $r->validate(['ma_ve' => 'required|string|max:40']);
        $this->service->board($id, trim($d['ma_ve']), $r->user()->id);

        return back()->with('success', 'Đã xác nhận lên xe.');
    }
}
