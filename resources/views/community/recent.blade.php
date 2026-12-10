@extends('layouts.app')
@section('content')
<section class="container-xl py-4"><h2 class="section-title">Chuyến vừa xem</h2>
<p class="text-muted">Tối đa 10 chuyến gần nhất. Danh sách được lưu trong 7 ngày kể từ lần xem gần nhất.</p>
@if(!$available)<div class="alert alert-warning">Chưa tải được danh sách vừa xem. Bạn có thể tiếp tục tìm chuyến.</div>@endif
<div class="row g-3">@forelse($items as $trip)<div class="col-md-6"><div class="card-soft p-4"><h5>{{ $trip->tuyen->ten_tuyen }}</h5><p>{{ $trip->ngay_khoi_hanh->format('d/m/Y') }} · {{ substr($trip->gio_khoi_hanh,0,5) }} · {{ number_format($trip->gia_ve,0,',','.') }}đ</p><a class="btn btn-outline-primary" href="{{ route('trip.detail',$trip->id) }}">Xem chuyến</a></div></div>@empty<p>Chưa có chuyến vừa xem.</p>@endforelse</div></section>
@endsection
