@extends('layouts.app')
@section('title','Gợi ý hành trình - Vé Xe Khách')
@section('content')
<section class="container-xl py-4">
<div class="card-soft p-4 mb-4">
<h1 class="section-title">Gợi ý hành trình</h1>
<p>Tìm tuyến đi thẳng hoặc kết nối qua một địa điểm trung gian.</p>
<form method="get" class="journey-search">
@foreach(['from'=>'Điểm đi','to'=>'Điểm đến'] as $field=>$label)
<div ><label for="journey-{{ $field }}" class="form-label">{{ $label }}</label>
<select id="journey-{{ $field }}" name="{{ $field }}" class="form-select" required>
<option value="">Chọn {{ mb_strtolower($label) }}</option>
@foreach($places as $place)<option value="{{ $place }}" @selected(($filters[$field]??'')===$place)>{{ $place }}</option>@endforeach
</select></div>
@endforeach
<div ><label for="journey-date" class="form-label">Ngày dự định đi</label><input id="journey-date" type="date" name="date" class="form-control" min="{{ today()->toDateString() }}" value="{{ $filters['date']??'' }}"></div>
<div ><label for="journey-transfers" class="form-label">Kết nối</label><select id="journey-transfers" class="form-select" name="transfers"><option value="1" @selected(($filters['transfers']??1)==1)>Tối đa 1 lần chuyển xe</option><option value="0" @selected(($filters['transfers']??1)==0)>Chỉ tuyến trực tiếp</option></select></div>
<div ><button class="btn btn-brand w-100">Tìm hành trình</button></div>
</form>
</div>
<p class="text-muted">Kết quả thể hiện kết nối giữa các tuyến, chưa xác nhận còn ghế hoặc giờ chuyển xe phù hợp. Hãy kiểm tra lịch chạy và đặt riêng từng chặng. Ngày chọn chỉ được dùng khi mở lịch chạy từng chặng.</p>
@if(!$available)<div class="alert alert-warning" role="alert">Chưa kết nối được mạng lưới tuyến. Bạn vẫn có thể <a href="{{ route('home') }}">tìm và đặt chuyến trực tiếp</a>.</div>
@elseif($searched)
<h2 class="h5 mb-3">{{ count($items) }} hành trình phù hợp</h2>
@forelse($items as $item)
<article class="card-soft p-4 mb-3">
<div class="d-flex flex-wrap gap-2 align-items-center mb-3"><span class="badge text-bg-primary">{{ $item['transfers']===0?'Đi thẳng':'Chuyển xe 1 lần' }}</span>@if($item['distance'])<span class="text-muted">Khoảng {{ number_format($item['distance']) }} km theo các tuyến</span>@endif</div>
@foreach($item['legs'] as $leg)
<div class="d-flex flex-wrap justify-content-between gap-3 py-3 {{ !$loop->last?'border-bottom':'' }}">
<div><strong>Chặng {{ $loop->iteration }}: {{ $leg->diem_di }} → {{ $leg->diem_den }}</strong><div class="small text-muted">Tuyến #{{ $leg->id }}@if($leg->thoi_gian_du_kien_ph) · Thời gian tuyến dự kiến {{ $leg->thoi_gian_du_kien_ph }} phút @endif</div></div>
<a class="btn btn-outline-primary align-self-center" href="{{ route('home',array_filter(['from'=>$leg->diem_di,'to'=>$leg->diem_den,'date'=>$filters['date']??null])).'#trip-results' }}">Xem lịch chạy chặng {{ $loop->iteration }}</a>
</div>
@endforeach
</article>
@empty<div class="card-soft p-4">Chưa có kết nối phù hợp trong phạm vi tối đa một điểm trung gian.</div>@endforelse
@else<div class="card-soft p-4">Chọn điểm đi và điểm đến để tìm hành trình.</div>@endif
</section>
@endsection
