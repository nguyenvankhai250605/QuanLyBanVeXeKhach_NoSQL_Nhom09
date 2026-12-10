@extends('layouts.app')
@section('content')

<section class="hero">
<div class="container-xl position-relative">
<div class="row align-items-center g-4">
<div class="col-lg-7">
<div class="hero-badge">🚌 Hệ thống đặt vé xe khách trực tuyến</div>
<h1>Đi muôn nơi, đặt vé trong vài giây.</h1>
<p class="mt-3">Tìm chuyến phù hợp, chọn ghế yêu thích và quản lý vé ngay trên một website.</p>
<div class="d-flex gap-2 mt-4">
<a class="btn btn-brand btn-lg" href="#search-box">Tìm chuyến ngay</a>
<a class="btn btn-soft btn-lg" href="{{ route('tickets.index') }}">Vé của tôi</a>
</div>
</div>
<div class="col-lg-5">
<div class="glass-card bg-white bg-opacity-10 border-0 text-white">
<div class="small opacity-75">Sẵn sàng cho chuyến đi tiếp theo</div>
<h4 class="mt-2">Chọn chuyến, chọn ghế, lên đường</h4>
<p class="mb-0">Xem lịch chạy, giá vé và sơ đồ ghế trước khi đặt.</p>
</div>
</div>
</div>
</div>
</section>
<section class="container-xl search-panel" id="search-box">
<div class="glass-card">
<h3 class="section-title">Tìm chuyến xe</h3>
<p class="section-subtitle">Chọn điểm đi, điểm đến và ngày khởi hành.</p>
@if($filterWarning)<div class="alert alert-warning">{{ $filterWarning }}</div>@endif
<form class="row g-3" method="get" action="{{ route('home') }}" data-trip-search>
<div class="col-md-3">
<label class="form-label fw-bold" for="from">Điểm đi</label>
<select id="from" name="from" class="form-select" data-search-from>
<option value="">Tất cả điểm đi</option>
@foreach($diemDiList as $point)<option value="{{ $point }}" @selected($selectedFrom === $point)>{{ $point }}</option>@endforeach
</select>
</div>
<div class="col-md-3">
<label class="form-label fw-bold" for="to">Điểm đến</label>
<select id="to" name="to" class="form-select" data-search-to @disabled(!$selectedFrom) aria-describedby="destination-help">
<option value="">{{ $selectedFrom ? 'Tất cả điểm đến' : 'Chọn điểm đi trước' }}</option>
@foreach($destinationOptions as $point)<option value="{{ $point }}" @selected($selectedTo === $point)>{{ $point }}</option>@endforeach
</select>
</div>
<div class="col-md-3">
<label class="form-label fw-bold" for="date">Ngày đi</label>
<input type="date" id="date" name="date" class="form-control" value="{{ request('date') }}">
</div>
<div class="col-md-3 d-grid align-items-end">
<button class="btn btn-brand btn-lg">Tìm chuyến</button>
</div>
<div class="col-md-3"><label class="form-label" for="bus-type">Loại xe</label><select id="bus-type" name="bus_type" class="form-select"><option value="">Tất cả loại xe</option>@foreach($busTypes as $type)<option @selected(request('bus_type')===$type)>{{ $type }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label" for="time-from">Giờ đi từ</label><input id="time-from" class="form-control" type="time" name="time_from" value="{{ request('time_from') }}"></div>
<div class="col-md-3"><label class="form-label" for="time-to">Giờ đi đến</label><input id="time-to" class="form-control" type="time" name="time_to" value="{{ request('time_to') }}"></div>
<div class="col-md-3"><label class="form-label" for="max-price">Giá tối đa (đ)</label><input id="max-price" class="form-control" type="number" min="0" name="max_price" value="{{ request('max_price') }}"></div>
</form>
<p id="destination-help" class="small text-muted mt-3 mb-0">Điểm đến chỉ hiển thị những nơi có tuyến từ điểm đi bạn chọn.</p>
<script type="application/json" id="trip-destinations">@json($destinationMap)</script>
</div>
</section>
<section class="container-xl mt-5" id="trip-results">
<h3 class="section-title mb-3">Chuyến xe đang mở bán</h3>
<div class="row g-4">@forelse($trips as $t)<div class="col-md-6 col-xl-4">
<div class="trip-card p-4 h-100">
<div class="trip-card-heading">
<div>
<h5 class="fw-black">{{ $t->tuyen->ten_tuyen }}</h5>
<div class="text-muted small">{{ $t->xe->loai_xe }} · {{ $t->xe->bien_so }}</div>
</div>
<span class="badge-status badge-paid trip-sale-badge">Còn {{ max(0,$t->xe->so_ghe-$t->occupied_seats) }} ghế</span>
</div>
<div class="d-flex gap-3 my-3">
<div class="pt-1">
<div class="route-dot">
</div>
<div class="route-line">
</div>
<div class="route-dot bg-primary">
</div>
</div>
<div>
<b>{{ $t->tuyen->diem_di }}</b>
<div class="text-muted small mb-3">Khởi hành {{ substr($t->gio_khoi_hanh,0,5) }} · {{ $t->ngay_khoi_hanh->format('d/m/Y') }}</div>
<b>{{ $t->tuyen->diem_den }}</b>
<div class="text-muted small">{{ $t->tuyen->thoi_gian_du_kien_ph }} phút dự kiến @if($t->ket_thuc_at) · Đến {{ $t->ket_thuc_at->format('H:i d/m') }} @endif</div>
</div>
</div>
<p class="small text-muted">{{ $t->xe->tien_ich }}</p><div class="d-flex justify-content-between align-items-center trip-card-footer">
<div>
<div class="text-muted small">Giá vé</div>
<div class="price">{{ number_format($t->gia_ve,0,',','.') }}đ</div>
</div>
<a class="btn btn-brand" href="{{ route('trip.detail',$t->id) }}">Chọn ghế</a>
</div>
</div>
</div>@empty<div class="col-12">
<div class="card-soft empty-state">
<h5>Không tìm thấy chuyến xe</h5>
<p>{{ request('date') ? 'Chưa có chuyến vào ngày này. Bạn vui lòng chọn ngày khác.' : 'Vui lòng chọn tuyến hoặc ngày khởi hành khác.' }}</p>
@if($alternativeDate)
<p>Ngày có chuyến gần nhất theo các bộ lọc hiện tại: <strong>{{ \Illuminate\Support\Carbon::parse($alternativeDate)->format('d/m/Y') }}</strong>.</p>
<a class="btn btn-brand" href="{{ route('home', array_merge(request()->except('page'), ['date'=>$alternativeDate])).'#trip-results' }}">Xem chuyến ngày {{ \Illuminate\Support\Carbon::parse($alternativeDate)->format('d/m/Y') }}</a>
@endif
</div>
</div>@endforelse</div>
<div class="mt-4">{{ $trips->onEachSide(1)->links() }}</div>
</section>
<section class="container-xl mt-5">
<div class="d-flex justify-content-between mb-3">
<h3 class="section-title">Tin tức du lịch</h3>
<a class="btn btn-outline-primary" href="{{ route('news.index') }}">Xem tất cả</a>
</div>
<div class="row g-4">@foreach($news as $n)<div class="col-md-4">
<div class="card-soft news-card h-100">
@if($n->image_url)<img src="{{ asset($n->image_url) }}" alt="{{ $n->title }}" loading="lazy">@endif
<div class="p-4">
<h5 class="fw-black">{{ $n->title }}</h5>
<p class="text-muted">{{ $n->subtitle }}</p>
<a class="btn btn-sm btn-outline-primary" href="{{ route('news.show',$n->id) }}">Đọc thêm</a>
</div>
</div>
</div>@endforeach</div>
</section>

@endsection

@push('scripts')
<script src="{{ asset('js/trip-search.js') }}?v=20261016-4"></script>
@endpush
