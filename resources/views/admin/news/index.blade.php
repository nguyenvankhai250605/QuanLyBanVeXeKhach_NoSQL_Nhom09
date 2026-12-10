@extends('layouts.admin')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><div><h1>Tin tức</h1><p class="text-muted mb-0">Quản lý bài viết hiển thị trên website khách hàng.</p></div><a class="btn btn-primary" href="{{ route('admin.news.create') }}">Thêm bài viết</a></div>
<form method="get" class="d-flex gap-2 mb-4"><input class="form-control" name="q" maxlength="200" value="{{ request('q') }}" placeholder="Tìm tiêu đề, mô tả" aria-label="Tìm bài viết"><button class="btn btn-primary text-nowrap">Tìm kiếm</button></form>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Bài viết</th><th>Ngày đăng</th><th>Thao tác</th></tr></thead><tbody>
@forelse($items as $item)<tr><td style="min-width:220px;max-width:500px;overflow-wrap:anywhere"><strong>{{ $item->title }}</strong><p class="small text-muted mb-0">{{ $item->subtitle }}</p></td><td class="text-nowrap">{{ $item->created_at->format('d/m/Y') }}</td><td style="min-width:190px"><a class="btn btn-sm btn-outline-secondary" href="{{ route('news.show',$item->id) }}" target="_blank" rel="noopener noreferrer">Xem</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.news.edit',$item->id) }}">Sửa</a> <form class="d-inline-block" method="post" action="{{ route('admin.news.destroy',$item->id) }}" onsubmit="return confirm('Xóa bài viết này? Thao tác không thể hoàn tác.');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Xóa</button></form></td></tr>
@empty<tr><td colspan="3" class="text-center py-4 text-muted">Chưa có bài viết phù hợp.</td></tr>@endforelse
</tbody></table></div>{{ $items->onEachSide(1)->links() }}</div>
@endsection
