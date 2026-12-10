@extends('layouts.admin')
@section('content')

<div class="ops-page-heading"><div><h1>Quản lý người dùng</h1><p>Mỗi nhân viên có tài khoản riêng để ghi nhận đúng người thực hiện.</p></div><a class="btn btn-primary" href="{{ route('admin.users.staff.create') }}">+ Thêm nhân viên</a></div>
<form method="get" class="d-flex gap-2 mb-4 flex-wrap">
<input class="form-control" name="q" value="{{ request('q') }}" placeholder="Tìm theo họ tên, email hoặc điện thoại" maxlength="100">
<select name="role" class="form-select w-auto" aria-label="Lọc vai trò"><option value="">Tất cả vai trò</option>@foreach(['Staff'=>'Nhân viên','Guest'=>'Khách hàng','Admin'=>'Quản trị'] as $role=>$label)<option value="{{ $role }}" @selected(request('role') === $role)>{{ $label }}</option>@endforeach</select>
<button class="btn btn-primary">Tìm kiếm</button>
</form>
<div class="card p-3">
<div class="table-responsive">
<table class="table align-middle">
<thead>
<tr>
<th>Tài khoản / Họ tên</th>
<th>Thông tin liên hệ</th>
<th>Vai trò</th>
<th>Trạng thái</th>
<th>Thao tác</th>
</tr>
</thead>
<tbody>@forelse($items as $u)<tr>
<td><small class="ops-trip-id">#{{ $u->id }}</small><strong class="d-block mt-1">{{ $u->ho_ten }}</strong></td>
<td>{{ $u->email }}<small class="ops-subline">{{ $u->phone ?: 'Chưa cập nhật số điện thoại' }}</small></td>
<td>
<form class="d-flex gap-2" method="post" action="{{ route('admin.users.role',$u->id) }}">@csrf<select name="role" class="form-select form-select-sm" aria-label="Vai trò của {{ $u->ho_ten }}">@foreach(['Guest'=>'Khách hàng','Staff'=>'Nhân viên','Admin'=>'Quản trị'] as $value=>$label)<option value="{{ $value }}" @selected($u->role===$value)>{{ $label }}</option>@endforeach</select>
<button class="btn btn-sm btn-outline-primary">Lưu</button>
</form>
</td>
<td>{{ $u->is_active?'Hoạt động':'Đã khóa' }}</td>
<td>
<form method="post" action="{{ route('admin.users.toggle',$u->id) }}">@csrf<button class="btn btn-sm btn-outline-danger" @disabled($u->id===auth()->id())>{{ $u->is_active?'Khóa':'Mở khóa' }}</button>
</form>
</td>
</tr>@empty<tr>
<td colspan="5">Không có người dùng phù hợp.</td>
</tr>@endforelse</tbody>
</table>
</div>{{ $items->onEachSide(1)->links() }}</div>

@endsection
