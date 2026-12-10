<?php

namespace App\Http\Controllers;

use App\Http\Requests\LichChayRequest;
use App\Http\Requests\TripFilterRequest;
use App\Services\ChuyenXeService;

class LichChayController extends Controller
{
    public function __construct(private ChuyenXeService $service) {}

    public function index(TripFilterRequest $r)
    {
        return view('lichchay.index', $this->service->trips($r->context()));
    }

    public function create()
    {
        return view('lichchay.form', $this->service->tripForm(null));
    }

    public function edit(int $id)
    {
        return view('lichchay.form', $this->service->tripForm($id));
    }

    public function store(LichChayRequest $r)
    {
        $this->service->saveTrip($r->validated());

        return redirect()->route('lichchay.index')->with('success', 'Đã thêm lịch chạy.');
    }

    public function update(LichChayRequest $r, int $id)
    {
        $this->service->saveTrip($r->validated(), $id);

        return redirect()->route('lichchay.index')->with('success', 'Đã cập nhật lịch chạy.');
    }

    public function destroy(int $id)
    {
        $this->service->deleteTrip($id);

        return back()->with('success', 'Đã xóa lịch chạy.');
    }
}
