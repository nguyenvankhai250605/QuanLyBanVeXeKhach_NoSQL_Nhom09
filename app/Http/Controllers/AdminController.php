<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateStaffRequest;
use App\Services\QuanTriService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function __construct(private QuanTriService $service) {}

    public function index()
    {
        return view('admin.dashboard', $this->service->dashboard());
    }

    public function users(Request $r)
    {
        $filters = $r->validate(['q' => 'nullable|string|max:100', 'role' => 'nullable|in:Admin,Staff,Guest']);

        return view('admin.users', ['items' => $this->service->users($filters['q'] ?? '', $filters['role'] ?? '')]);
    }

    public function createStaff()
    {
        return view('admin.staff-create');
    }

    public function storeStaff(CreateStaffRequest $r)
    {
        $staff = $this->service->createStaff($r->validated());

        return redirect()->route('admin.users', ['role' => 'Staff'])->with('success', 'Đã tạo tài khoản nhân viên '.$staff->ho_ten.'. Hãy bàn giao thông tin đăng nhập trực tiếp cho nhân viên.');
    }

    public function toggle(Request $r, int $id)
    {
        $this->service->toggle($id, $r->user()->id);

        return back()->with('success', 'Đã cập nhật trạng thái tài khoản.');
    }

    public function role(Request $r, int $id)
    {
        $d = $r->validate(['role' => 'required|in:Admin,Staff,Guest']);
        $this->service->role($id, $r->user()->id, $d['role']);

        return back()->with('success', 'Đã cập nhật quyền.');
    }
}
