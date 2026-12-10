@extends('layouts.admin')
@section('content')
<div class="ops-page-heading"><div><span class="ops-eyebrow">ĐIỀU HÀNH CHUYẾN XE</span><h1>Lịch chạy</h1><p>Chọn đúng ngày, giờ và xe để tra cứu hành khách{{ auth()->user()->role === 'Staff' ? ' và soát vé' : '' }}.</p></div>@if(auth()->user()->role === 'Admin')<a class="btn btn-primary" href="{{ route('lichchay.create') }}">+ Thêm lịch chạy</a>@endif</div>
<div class="ops-quick-dates" aria-label="Chọn nhanh ngày khởi hành">
    <a class="btn btn-sm btn-outline-primary" href="{{ route('lichchay.index', ['date_from'=>today()->toDateString(), 'date_to'=>today()->toDateString()]) }}">Hôm nay</a>
    <a class="btn btn-sm btn-outline-primary" href="{{ route('lichchay.index', ['date_from'=>today()->addDay()->toDateString(), 'date_to'=>today()->addDay()->toDateString()]) }}">Ngày mai</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('lichchay.index', ['date_from'=>'', 'date_to'=>'']) }}">Tất cả ngày</a>
</div>
<form method="get" action="{{ route('lichchay.index') }}" class="card ops-filter-card">
    <div class="ops-filter-grid">
        <div><label for="trip-q" class="form-label">Mã chuyến / từ khóa</label><input id="trip-q" name="q" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="#125, tuyến hoặc biển số" maxlength="100"></div>
        <div><label for="date-from" class="form-label">Từ ngày</label><input id="date-from" type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}"></div>
        <div><label for="date-to" class="form-label">Đến ngày</label><input id="date-to" type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}"></div>
        <div><label for="route-filter" class="form-label">Tuyến xe</label><select id="route-filter" name="route_id" class="form-select"><option value="">Tất cả tuyến</option>@foreach($routes as $r)<option value="{{ $r->id }}" @selected(($filters['route_id'] ?? '') == $r->id)>{{ $r->ten_tuyen }}{{ $r->is_active ? '' : ' (Ngừng hoạt động)' }}</option>@endforeach</select></div>
        <div><label for="bus-filter" class="form-label">Biển số xe</label><select id="bus-filter" name="bus_id" class="form-select"><option value="">Tất cả xe</option>@foreach($buses as $b)<option value="{{ $b->id }}" @selected(($filters['bus_id'] ?? '') == $b->id)>{{ $b->bien_so }}{{ $b->is_active ? '' : ' (Ngừng hoạt động)' }}</option>@endforeach</select></div>
        <div><label for="status-filter" class="form-label">Trạng thái</label><select id="status-filter" name="status" class="form-select"><option value="">Tất cả trạng thái</option>@foreach(['Open'=>'Mở bán','Closed'=>'Đóng bán','Cancelled'=>'Đã hủy'] as $value=>$label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="time-from" class="form-label">Từ giờ khởi hành</label><input id="time-from" name="time_from" type="time" class="form-control" value="{{ $filters['time_from'] ?? '' }}"></div>
        <div><label for="time-to" class="form-label">Đến giờ khởi hành</label><input id="time-to" name="time_to" type="time" class="form-control" value="{{ $filters['time_to'] ?? '' }}"></div>
    </div>
    <div class="ops-filter-actions"><p>Bỏ trống hai ô ngày để tra cứu tất cả ngày. Khoảng giờ áp dụng cho từng ngày đã chọn.</p><div class="d-flex gap-2"><a class="btn btn-outline-secondary" href="{{ route('lichchay.index') }}">Đặt lại</a><button class="btn btn-primary">Lọc chuyến</button></div></div>
</form>
<div class="ops-results-heading"><strong>{{ number_format($items->total()) }} chuyến phù hợp</strong><span>Sắp xếp theo ngày và giờ khởi hành tăng dần</span></div>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle ops-trips-table"><thead><tr><th>Chuyến / Tuyến xe</th><th>Xe</th><th>Khởi hành</th><th>Giá vé</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($items as $t)<tr>
<td><span class="ops-trip-id">#{{ $t->id }}</span><strong class="d-block mt-1">{{ $t->tuyen->ten_tuyen }}</strong></td>
<td><strong>{{ $t->xe->bien_so }}</strong><small class="ops-subline">{{ $t->xe->loai_xe }}</small></td>
<td><strong>{{ substr($t->gio_khoi_hanh,0,5) }}</strong><span class="ops-subline">{{ $t->ngay_khoi_hanh->format('d/m/Y') }}</span></td>
<td class="text-nowrap">{{ number_format($t->gia_ve,0,',','.') }}đ</td>
<td><span class="ops-status ops-status-{{ strtolower($t->trang_thai) }}">{{ ['Open'=>'Mở bán','Closed'=>'Đóng bán','Cancelled'=>'Đã hủy'][$t->trang_thai] }}</span></td>
<td><div class="ops-row-actions"><a class="btn btn-sm btn-outline-primary" href="{{ route('operations.manifest',['id'=>$t->id, ...$filters]) }}">{{ auth()->user()->role === 'Staff' ? 'Hành khách / Soát vé' : 'Xem hành khách' }}</a>@if(auth()->user()->role === 'Admin')<a class="btn btn-sm btn-outline-secondary" href="{{ route('lichchay.edit',$t->id) }}">Sửa</a><form method="post" action="{{ route('lichchay.destroy',$t->id) }}" onsubmit="return confirm('Xóa lịch chạy này?');">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Xóa</button></form>@endif</div></td>
</tr>@empty<tr><td colspan="6"><div class="ops-empty"><strong>Không có chuyến phù hợp với bộ lọc.</strong><p>Thử đổi ngày khởi hành hoặc chọn “Tất cả ngày”.</p><a class="btn btn-outline-primary" href="{{ route('lichchay.index',['date_from'=>'','date_to'=>'']) }}">Xem tất cả ngày</a></div></td></tr>@endforelse
</tbody></table></div>{{ $items->onEachSide(1)->links() }}</div>
@endsection
