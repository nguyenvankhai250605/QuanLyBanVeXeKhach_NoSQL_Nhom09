@extends('layouts.app')
@section('content')

<section class="container-xl py-4">
<div class="row g-4">
<div class="col-lg-8">
<div class="card-soft p-4 mb-4">
<div class="d-flex justify-content-between gap-3">
<div>
<div class="text-muted fw-bold mb-1">Chi tiết chuyến</div>
<h2 class="section-title">{{ $trip->tuyen->ten_tuyen }}</h2>
<div>{{ $trip->xe->loai_xe }} · Biển số: <b>{{ $trip->xe->bien_so }}</b>
</div>
</div>
<div class="text-end">
<div class="text-muted small">Giá mỗi ghế</div>
<div class="price">{{ number_format($trip->gia_ve,0,',','.') }}đ</div>
</div>
</div>
<p class="small text-muted mt-3">{{ $trip->xe->tien_ich }}</p><hr>
<div class="row g-3">
<div class="col-sm-4">
<div class="timeline-icon mb-2">A</div>
<b>{{ $trip->tuyen->diem_di }}</b>
<div class="text-muted">Điểm đi</div>
</div>
<div class="col-sm-4">
<div class="timeline-icon mb-2">⏱</div>
<b>{{ $trip->ngay_khoi_hanh->format('d/m/Y') }} · {{ substr($trip->gio_khoi_hanh,0,5) }}</b>
<div class="text-muted">Khởi hành</div>
</div>
<div class="col-sm-4">
<div class="timeline-icon mb-2">B</div>
<b>{{ $trip->tuyen->diem_den }}</b>
<div class="text-muted">Điểm đến</div>
</div>
</div>
</div>
@if(!$canBook)<div class="alert alert-warning">Chuyến này đã khởi hành hoặc không còn mở bán.</div>@endif
<form id="booking-form" method="post" action="{{ route('booking.store') }}" data-price="{{ $trip->gia_ve }}" data-seat-form data-can-book="{{ $canBook?1:0 }}" data-refresh-url="{{ route('trip.seats',$trip->id) }}">@csrf<input type="hidden" name="lich_chay_id" value="{{ $trip->id }}">
<div class="card-soft p-4">
<h4 class="section-title">Chọn ghế</h4>
<p class="text-muted">Ghế xám đã được đặt. Mỗi lần đặt tối đa 10 ghế.</p>
<p class="small text-muted" data-seat-refresh role="status">
</p>
@forelse($seats->groupBy('tang') as $floor=>$floorSeats)<h6 class="mt-4">Tầng {{ $floor }}</h6>
<div class="seat-map" style="grid-template-columns:repeat({{ ['2-2'=>5,'1-1'=>3,'1-1-1'=>5][$trip->xe->mau_ghe] ?? 5 }},minmax(0,1fr));max-width:480px">@foreach($floorSeats as $s)<label style="grid-row:{{ $s->hang ?: intdiv($loop->index,(['2-2'=>4,'1-1'=>2,'1-1-1'=>3][$trip->xe->mau_ghe]??4))+1 }};grid-column:{{ $trip->xe->mau_ghe==='2-2' ? ((($s->cot??($loop->index%4+1)))>2?($s->cot??($loop->index%4+1))+1:($s->cot??($loop->index%4+1))) : (($s->cot??($loop->index%(['1-1'=>2,'1-1-1'=>3][$trip->xe->mau_ghe]??4)+1))*2-1) }}" class="seat {{ in_array($s->id,$bookedSeats)?'seat-booked':'seat-available' }}">
<input type="checkbox" name="ghe_ids[]" value="{{ $s->id }}" data-name="{{ $s->so_ghe }}" @checked(in_array($s->id,old('ghe_ids',[]))) @disabled(!$canBook || in_array($s->id,$bookedSeats))>
<span>{{ $s->so_ghe }}</span>
</label>@endforeach</div>@empty<div class="alert alert-warning">Xe chưa có dữ liệu ghế.</div>@endforelse
</div>
<div class="card-soft p-4 mt-3"><h4 class="section-title">Điểm đón và điểm trả</h4>
@if($points->isNotEmpty())<div class="row g-3"><div class="col-md-6"><label for="diem-don" class="form-label">Điểm đón</label><select id="diem-don" class="form-select" name="diem_don_id" required><option value="">Chọn điểm đón</option>@foreach($points->where('cho_don',true) as $point)<option value="{{ $point->id }}" @selected(old('diem_don_id')==$point->id)>{{ $point->ten }} · {{ $trip->khoi_hanh_at->copy()->addMinutes($point->so_phut)->format('H:i d/m') }} — {{ $point->dia_chi }}</option>@endforeach</select></div>
<div class="col-md-6"><label for="diem-tra" class="form-label">Điểm trả</label><select id="diem-tra" class="form-select" name="diem_tra_id" required><option value="">Chọn điểm trả</option>@foreach($points->where('cho_tra',true) as $point)<option value="{{ $point->id }}" @selected(old('diem_tra_id')==$point->id)>{{ $point->ten }} · {{ $trip->khoi_hanh_at->copy()->addMinutes($point->so_phut)->format('H:i d/m') }} — {{ $point->dia_chi }}</option>@endforeach</select></div></div>
@else<p class="mb-0">Đón tại {{ $trip->tuyen->diem_di }}, trả tại {{ $trip->tuyen->diem_den }}. Nhà xe sẽ liên hệ xác nhận địa điểm cụ thể.</p>@endif
</div>
<div class="card-soft p-4 mt-3"><h4 class="section-title">Thông tin hành khách</h4><p class="small text-muted">Chọn ghế để nhập hành khách tương ứng. Bạn có thể đặt hộ người khác.</p><script type="application/json" id="old-passengers">@json(old('passengers',[]))</script><div data-passengers data-name="{{ auth()->user()?->ho_ten }}" data-phone="{{ auth()->user()?->phone }}"></div></div>
</form>
</div>
<div class="col-lg-4">
<div class="card-soft p-4 booking-summary">
<h4 class="section-title">Tóm tắt đặt vé</h4>
<p class="mt-3 fw-bold">{{ $trip->tuyen->ten_tuyen }}</p>
<p>{{ $trip->ngay_khoi_hanh->format('d/m/Y') }} · {{ substr($trip->gio_khoi_hanh,0,5) }}</p>
<div>Ghế: <b data-seat-selected>Chưa chọn ghế</b>
</div>
<hr>
<div class="d-flex justify-content-between">
<span>Số ghế</span>
<b data-seat-count>0</b>
</div>
<div class="d-flex justify-content-between mt-2">
<span>Tạm tính</span>
<b class="price" data-seat-total>0đ</b>
</div>
<button class="btn btn-brand w-100 mt-4" form="booking-form" data-book-button disabled>Tiếp tục thanh toán</button>@guest<p class="text-muted small mt-2">Bạn cần <a href="{{ route('login') }}">đăng nhập</a> để đặt vé.</p>@endguest<a class="btn btn-outline-secondary w-100 mt-2" href="{{ route('home') }}">Quay lại tìm chuyến</a>
</div>
</div>
</div>
</section>

@include('community.reviews')
@endsection
