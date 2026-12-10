<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewsRequest;
use App\Services\NewsService;
use Illuminate\Http\Request;

class AdminNewsController extends Controller
{
    public function __construct(private NewsService $service) {}

    public function index(Request $r)
    {
        $q = $r->validate(['q' => ['nullable', 'string', 'max:200']])['q'] ?? '';

        return view('admin.news.index', ['items' => $this->service->search($q)]);
    }

    public function create()
    {
        return view('admin.news.form', ['item' => null]);
    }

    public function store(NewsRequest $r)
    {
        $this->service->save($r->validated());

        return redirect()->route('admin.news.index')->with('success', 'Đã đăng bài viết.');
    }

    public function edit(int $id)
    {
        return view('admin.news.form', ['item' => $this->service->find($id)]);
    }

    public function update(NewsRequest $r, int $id)
    {
        $this->service->save($r->validated(), $id);

        return redirect()->route('admin.news.index')->with('success', 'Đã cập nhật bài viết.');
    }

    public function destroy(int $id)
    {
        $this->service->delete($id);

        return redirect()->route('admin.news.index')->with('success', 'Đã xóa bài viết.');
    }
}
