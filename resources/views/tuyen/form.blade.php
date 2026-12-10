@extends('layouts.admin')
@section('content')

<h1 class="mb-4">{{ $item?'Cập nhật tuyến':'Thêm tuyến xe' }}</h1>
<div class="card p-4">
<form method="post" action="{{ $item?route('tuyen.update',$item->id):route('tuyen.store') }}">@csrf @if($item) @method('PUT') @endif
<div class="row g-3">@foreach(['diem_di'=>'Điểm đi','diem_den'=>'Điểm đến'] as $name=>$label)<div class="col-md-6">
<label for="{{ $name }}" class="form-label">{{ $label }}</label>
<input id="{{ $name }}" name="{{ $name }}" class="form-control" maxlength="100" value="{{ old($name,$item?->$name) }}" required>
</div>@endforeach
@foreach(['khoang_cach_km'=>'Khoảng cách (km)','thoi_gian_du_kien_ph'=>'Thời gian dự kiến (phút)'] as $name=>$label)<div class="col-md-6">
<label for="{{ $name }}" class="form-label">{{ $label }}</label>
<input id="{{ $name }}" type="number" name="{{ $name }}" class="form-control" value="{{ old($name,$item?->$name) }}" min="1">
</div>@endforeach</div>
<div class="form-check mt-4">
<input type="hidden" name="is_active" value="0">
<input id="active" class="form-check-input" type="checkbox" name="is_active" value="1" @checked(old('is_active',$item?->is_active??true))>
<label for="active" class="form-check-label">Đang hoạt động</label>
</div>
@if(!$item)
<div class="border rounded-3 p-3 mt-4">
    <input type="hidden" name="create_reverse" value="0">
    <div class="form-check">
        <input id="create_reverse" class="form-check-input" type="checkbox" name="create_reverse" value="1" @checked(old('create_reverse', true)) aria-describedby="reverse-route-help">
        <label for="create_reverse" class="form-check-label fw-semibold">Tạo thêm tuyến chiều ngược lại</label>
    </div>
    <p class="small text-muted mt-2 mb-0" id="reverse-route-help">
        <span data-reverse-preview>Chiều về sẽ đảo điểm đi và điểm đến.</span>
        Khoảng cách, thời gian dự kiến và trạng thái được sao chép làm giá trị ban đầu. Nếu đã tồn tại, tuyến chiều về được giữ nguyên.
    </p>
    <p class="small text-muted mt-2 mb-0">Chỉ tạo tuyến, chưa tạo lịch chạy. Bạn chọn xe, ngày giờ và giá riêng cho mỗi chiều trong mục Lịch chạy.</p>
</div>
@else
<p class="small text-muted mt-3 mb-0">Thay đổi ở đây chỉ áp dụng cho tuyến đang sửa. Chiều ngược lại được quản lý riêng.</p>
@endif
<div class="mt-4">
<button class="btn btn-primary">Lưu tuyến</button>
<a class="btn btn-outline-secondary" href="{{ route('tuyen.index') }}">Quay lại</a>
</div>
</form>
</div>

@endsection
