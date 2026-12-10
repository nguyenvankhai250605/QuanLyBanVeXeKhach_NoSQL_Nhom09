@extends('layouts.admin')
@section('content')
<div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><h1>Xe và sơ đồ ghế</h1><a class="btn btn-primary" href="{{ route('admin.buses.create') }}">Thêm xe</a></div>
<form class="d-flex gap-2 mb-3"><input class="form-control" name="q" placeholder="Tìm biển số" value="{{ request('q') }}"><button class="btn btn-outline-primary">Tìm</button></form>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Biển số</th><th>Loại xe</th><th>Sơ đồ</th><th>Tiện ích</th><th>Trạng thái</th><th></th></tr></thead><tbody>
@forelse($items as $bus)<tr><td>{{ $bus->bien_so }}</td><td>{{ $bus->loai_xe }}<br><small>{{ $bus->hang_xe }} {{ $bus->nam_san_xuat }}</small></td><td>{{ $bus->so_ghe }} chỗ · {{ $bus->so_tang }} tầng · {{ $bus->mau_ghe }}</td><td>{{ $bus->tien_ich ?: '—' }}</td><td>{{ $bus->is_active?'Hoạt động':'Ngừng hoạt động' }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.buses.edit',$bus->id) }}">Sửa</a></td></tr>@empty<tr><td colspan="6">Chưa có xe.</td></tr>@endforelse
</tbody></table></div>{{ $items->links() }}</div>
@endsection