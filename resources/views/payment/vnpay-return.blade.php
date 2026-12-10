@extends('layouts.app')
@section('title','Kết quả VNPAY Sandbox - Vé Xe Khách')
@push('styles')<link rel="stylesheet" href="{{ asset('css/checkout.css') }}?v=20261023-10">@endpush
@section('content')
<section class="container-xl payment-success-page" data-vnpay-result data-query-url="{{ route('vnpay.query',$booking->id) }}" data-csrf="{{ csrf_token() }}" data-status-url="{{ route('vnpay.status',$booking->id) }}">
<div class="card-soft p-4 p-md-5 text-center">
<span class="checkout-eyebrow">VNPAY SANDBOX</span><h1 class="h3 section-title mt-3" data-result-title>Đang kiểm tra thanh toán</h1>
<p class="text-muted mt-3" data-result-message>Hệ thống đang chờ xác nhận từ VNPAY. Bạn chưa cần thanh toán lại.</p>
<p class="small text-muted">Đơn #{{ str_pad($booking->id,5,'0',STR_PAD_LEFT) }} · {{ number_format($booking->tong_tien,0,',','.') }}đ</p>
@if($returnCode==='24')<p class="small text-muted">Bạn đã hủy thao tác tại cổng thanh toán. Website sẽ kiểm tra trạng thái cuối cùng của đơn.</p>@endif
<div class="d-flex flex-wrap justify-content-center gap-2 mt-4"><button class="btn btn-primary" type="button" data-check-status>Kiểm tra lại</button><a class="btn btn-outline-primary" href="{{ route('payment',['datVeId'=>$booking->id]) }}">Quay lại thanh toán</a><a class="btn btn-outline-secondary" href="{{ route('tickets.index') }}">Vé của tôi</a></div>
<noscript><form method="post" action="{{ route('vnpay.query',$booking->id) }}">@csrf<button class="btn btn-primary mt-3">Kiểm tra trực tiếp VNPay</button></form></noscript>
</div></section>
@endsection
@push('scripts')<script src="{{ asset('js/vnpay-result.js') }}?v=20261023-10"></script>@endpush
