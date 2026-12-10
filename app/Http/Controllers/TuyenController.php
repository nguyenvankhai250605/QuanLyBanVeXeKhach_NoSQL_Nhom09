<?php

namespace App\Http\Controllers;

use App\Http\Requests\TuyenRequest;
use App\Services\ChuyenXeService;
use Illuminate\Http\Request;

class TuyenController extends Controller
{
    public function __construct(private ChuyenXeService $service) {}

    public function index(Request $r)
    {
        return view('tuyen.index', $this->service->routes(substr((string) $r->query('q', ''), 0, 100)));
    }

    public function create()
    {
        return view('tuyen.form', $this->service->routeForm(null));
    }

    public function edit(int $id)
    {
        return view('tuyen.form', $this->service->routeForm($id));
    }

    public function store(TuyenRequest $r)
    {
        $message = $this->service->saveRoute($r->validated());

        return redirect()->route('tuyen.index')->with('success', $message);
    }

    public function update(TuyenRequest $r, int $id)
    {
        $this->service->saveRoute($r->validated(), $id);

        return redirect()->route('tuyen.index')->with('success', 'Đã cập nhật tuyến.');
    }

    public function destroy(int $id)
    {
        $this->service->deleteRoute($id);

        return back()->with('success', 'Đã xóa tuyến.');
    }
}
