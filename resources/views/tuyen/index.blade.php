@extends('layouts.admin')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-4">
<h1>{{ auth()->user()->role === 'Admin' ? 'Tuyến xe' : 'Tra cứu tuyến xe' }}</h1>
@if(auth()->user()->role === 'Admin')<a class="btn btn-primary" href="{{ route('tuyen.create') }}">Thêm tuyến</a>@endif
</div>
<form method="get" class="d-flex gap-2 mb-4">
<input class="form-control" name="q" value="{{ request('q') }}" placeholder="Tìm điểm đi, điểm đến" maxlength="100">
<button class="btn btn-primary">Tìm kiếm</button>
</form>
<div class="card p-3">
<div class="table-responsive">
<table class="table align-middle">
<thead>
<tr>
<th>Tuyến</th>
<th>Khoảng cách</th>
<th>Thời gian dự kiến</th>
<th>Trạng thái</th>
@if(auth()->user()->role === 'Admin')<th>Thao tác</th>@endif
</tr>
</thead>
<tbody>@forelse($items as $t)<tr>
<td>{{ $t->ten_tuyen }}</td>
<td>{{ $t->khoang_cach_km }} km</td>
<td>{{ $t->thoi_gian_du_kien_ph }} phút</td>
<td>{{ $t->is_active?'Hoạt động':'Ngừng hoạt động' }}</td>
@if(auth()->user()->role === 'Admin')<td>
<a class="btn btn-sm btn-outline-primary" href="{{ route('tuyen.edit',$t->id) }}">Sửa</a>
<form class="d-inline-block" method="post" action="{{ route('tuyen.destroy',$t->id) }}" onsubmit="return confirm('Xóa tuyến này?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Xóa</button>
</form>
</td>@endif
</tr>@empty<tr>
<td colspan="{{ auth()->user()->role === 'Admin' ? 5 : 4 }}">Không có tuyến phù hợp.</td>
</tr>@endforelse</tbody>
</table>
</div>{{ $items->onEachSide(1)->links() }}</div>

@endsection
