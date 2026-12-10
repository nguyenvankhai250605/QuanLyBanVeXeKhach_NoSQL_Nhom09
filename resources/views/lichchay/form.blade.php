@extends('layouts.admin')
@section('content')

<h1 class="mb-4">{{ $item?'Cập nhật lịch chạy':'Thêm lịch chạy' }}</h1>
<div class="card p-4">
<form method="post" action="{{ $item?route('lichchay.update',$item->id):route('lichchay.store') }}">@csrf @if($item) @method('PUT') @endif <div class="row g-3">
<div class="col-md-6">
<label for="tuyen_id" class="form-label">Tuyến</label>
<select id="tuyen_id" name="tuyen_id" class="form-select" required>
<option value="">Chọn tuyến</option>@foreach($tuyens as $t)<option value="{{ $t->id }}" @selected(old('tuyen_id',$item?->tuyen_id)==$t->id)>{{ $t->ten_tuyen }}</option>@endforeach</select>
</div>
<div class="col-md-6">
<label for="xe_id" class="form-label">Xe</label>
<select id="xe_id" name="xe_id" class="form-select" required>
<option value="">Chọn xe</option>@foreach($xes as $x)<option value="{{ $x->id }}" @selected(old('xe_id',$item?->xe_id)==$x->id)>{{ $x->bien_so }} · {{ $x->loai_xe }} · {{ $x->so_ghe }} ghế</option>@endforeach</select>
</div>
<div class="col-md-6">
<label for="ngay" class="form-label">Ngày khởi hành</label>
<input id="ngay" type="date" name="ngay_khoi_hanh" class="form-control" value="{{ old('ngay_khoi_hanh',$item?->ngay_khoi_hanh?->format('Y-m-d')) }}" required>
</div>
<div class="col-md-6">
<label for="gio" class="form-label">Giờ khởi hành</label>
<input id="gio" type="time" name="gio_khoi_hanh" class="form-control" value="{{ old('gio_khoi_hanh',$item?substr($item->gio_khoi_hanh,0,5):'07:00') }}" required>
</div>
<div class="col-md-6"><label class="form-label" for="ket_thuc_at">Đến dự kiến</label><input id="ket_thuc_at" type="datetime-local" class="form-control" name="ket_thuc_at" value="{{ old('ket_thuc_at',$item?->ket_thuc_at?->format('Y-m-d\TH:i')) }}"><small class="text-muted">Để trống để tính theo thời gian của tuyến. Thời gian chuẩn bị giữa hai chuyến: {{ config('booking.turnaround_minutes') }} phút.</small></div>
<div class="col-md-6">
<label for="gia" class="form-label">Giá vé (VNĐ)</label>
<input id="gia" type="number" name="gia_ve" class="form-control" min="1000" step="1000" value="{{ old('gia_ve',$item?->gia_ve) }}" required>
</div>
<div class="col-md-6">
<label for="trang_thai" class="form-label">Trạng thái</label>
<select id="trang_thai" name="trang_thai" class="form-select">@foreach(['Open'=>'Mở bán','Closed'=>'Đóng bán','Cancelled'=>'Đã hủy'] as $v=>$label)<option value="{{ $v }}" @selected(old('trang_thai',$item?->trang_thai??'Open')===$v)>{{ $label }}</option>@endforeach</select>
</div>
</div>
<div class="mt-4">
<button class="btn btn-primary">Lưu lịch chạy</button>
<a class="btn btn-outline-secondary" href="{{ route('lichchay.index') }}">Quay lại</a>
</div>
</form>
</div>

@endsection
