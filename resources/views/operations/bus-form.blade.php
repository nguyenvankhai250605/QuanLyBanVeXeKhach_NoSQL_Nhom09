@extends('layouts.admin')
@section('content')
<h1>{{ $item?'Cập nhật xe':'Thêm xe' }}</h1>
<div class="card p-4"><form method="post" action="{{ $item?route('admin.buses.update',$item->id):route('admin.buses.store') }}">@csrf @if($item)@method('PUT')@endif
<div class="row g-3">
@foreach(['bien_so'=>'Biển số','hang_xe'=>'Hãng xe','nam_san_xuat'=>'Năm sản xuất'] as $field=>$label)<div class="col-md-4"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" class="form-control" name="{{ $field }}" type="{{ $field==='nam_san_xuat'?'number':'text' }}" value="{{ old($field,$item?->$field) }}" @required($field==='bien_so')></div>@endforeach
<div class="col-md-4"><label class="form-label" for="loai-xe">Loại xe</label><input id="loai-xe" name="loai_xe" list="bus-types" class="form-control" maxlength="32" value="{{ old('loai_xe',$item?->loai_xe) }}" required><datalist id="bus-types"><option value="Ghế ngồi"><option value="Giường nằm"><option value="Limousine"></datalist></div>
<div class="col-md-4"><label for="so-ghe" class="form-label">Tổng số chỗ</label><input id="so-ghe" type="number" min="1" max="80" name="so_ghe" class="form-control" value="{{ old('so_ghe',$item?->so_ghe??40) }}" required></div>
<div class="col-md-4"><label for="so-tang" class="form-label">Số tầng</label><select id="so-tang" class="form-select" name="so_tang">@foreach([1,2] as $n)<option value="{{ $n }}" @selected(old('so_tang',$item?->so_tang??1)==$n)>{{ $n }}</option>@endforeach</select></div>
<div class="col-md-4"><label for="mau-ghe" class="form-label">Mẫu sơ đồ mỗi hàng</label><select id="mau-ghe" name="mau_ghe" class="form-select">@foreach(['2-2'=>'2 ghế mỗi bên lối đi','1-1'=>'1 ghế mỗi bên lối đi','1-1-1'=>'3 dãy giường'] as $key=>$label)<option value="{{ $key }}" @selected(old('mau_ghe',$item?->mau_ghe??'2-2')===$key)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-8"><label for="tien-ich" class="form-label">Tiện ích của xe</label><textarea id="tien-ich" class="form-control" name="tien_ich" maxlength="1000">{{ old('tien_ich',$item?->tien_ich) }}</textarea></div>
</div><label class="form-check mt-3"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active',$item?->is_active??true))>Đang hoạt động</label>
<p class="text-muted small mt-3">Số chỗ là tổng của các tầng. Mã ghế A ở tầng 1, B ở tầng 2. Xe đã có lịch chạy không được thay đổi số chỗ, số tầng hoặc mẫu sơ đồ.</p>
<button class="btn btn-primary mt-2">Lưu xe</button> <a class="btn btn-outline-secondary mt-2" href="{{ route('admin.buses') }}">Quay lại</a></form>
@if($item)<details class="mt-4"><summary>Sơ đồ ghế hiện tại</summary>@foreach($item->ghes->groupBy('tang') as $floor=>$seats)<p class="mt-2">Tầng {{ $floor }}: {{ $seats->pluck('so_ghe')->join(', ') }}</p>@endforeach</details>@endif</div>
@endsection