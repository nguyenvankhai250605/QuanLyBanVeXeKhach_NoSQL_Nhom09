@extends('layouts.app')
@section('title', 'Vé đã phát hành - Vé Xe Khách')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/checkout.css') }}?v=20261016-5">
<link rel="stylesheet" href="{{ asset('css/booking-details.css') }}?v=20261023-1">
@endpush
@section('content')
<section class="container-xl payment-success-page">
    <div class="success-intro"><span class="success-tick" aria-hidden="true">✓</span><span class="checkout-eyebrow">ĐẶT VÉ HOÀN TẤT</span><h1>Vé của bạn đã sẵn sàng</h1><p>{{ $booking->thanhToan?->provider === 'VNPAY Sandbox' ? 'Thanh toán đã được VNPAY xác nhận. Lưu mã vé để tra cứu chuyến đi.' : 'Thanh toán đã được ghi nhận. Lưu mã vé để tra cứu chuyến đi.' }}</p></div>
    <article class="issued-ticket">
        <div class="issued-ticket-heading"><span class="issued-brand"><img class="brand-logo brand-logo-ticket" src="{{ asset('images/brand-logo.jpg') }}" alt="Logo Vé Xe Khách" width="40" height="40"> <b>Vé Xe Khách</b></span><span class="issued-status">Đã phát hành vé</span></div>
        <div class="issued-ticket-content"><div class="checkout-route"><strong>{{ $booking->lichChay->tuyen->diem_di }}</strong><span aria-hidden="true">→</span><strong>{{ $booking->lichChay->tuyen->diem_den }}</strong></div><p class="checkout-bus">{{ $booking->lichChay->xe->loai_xe }} · {{ $booking->lichChay->xe->bien_so }}</p>
        <div class="checkout-trip-details"><div><span>Ngày đi</span><b>{{ $booking->lichChay->ngay_khoi_hanh->format('d/m/Y') }}</b></div><div><span>Giờ khởi hành</span><b>{{ substr($booking->lichChay->gio_khoi_hanh,0,5) }}</b></div><div><span>Ghế</span><div class="checkout-seats">@foreach($booking->chiTiets as $detail)<b>{{ $detail->ghe->so_ghe }}</b>@endforeach</div></div></div>
        <div class="issued-passenger"><div><span>Người đặt</span><strong>{{ $customer->ho_ten }}</strong></div><div><span>Mã đặt vé</span><strong>#{{ str_pad($booking->id,5,'0',STR_PAD_LEFT) }}</strong></div><div><span>Đã thanh toán</span><strong>{{ number_format($booking->tong_tien,0,',','.') }}đ</strong></div></div></div>
        <div class="issued-code-section"><div><span>MÃ VÉ CỦA BẠN</span><strong>{{ $booking->ve->ma_ve }}</strong></div><button type="button" class="issued-copy" data-copy-ticket="{{ $booking->ve->ma_ve }}">Sao chép mã vé</button></div>
        <section class="issued-travel-details" aria-label="Điểm đón trả và hành khách">@include('partials.passengers')</section>
        <div class="issued-ticket-bottom">
            <div class="issued-print"><h2>Lưu vé cho chuyến đi</h2><p>Bạn có thể xuất trình mã QR trên điện thoại hoặc lưu bản PDF để sử dụng khi lên xe.</p><a class="btn btn-outline-primary" href="{{ route('tickets.print',$booking->id) }}">In / Lưu PDF vé</a></div>
            @include('partials.qr')
        </div>
        <p class="issued-note">Thông tin đơn và mã vé được lưu tại mục Vé của tôi.</p>
    </article>
    <p class="success-copy-feedback" data-copy-feedback role="status" aria-live="polite"></p>
    <div class="success-actions"><a class="btn btn-brand" href="{{ route('tickets.index') }}">Xem vé của tôi</a><a class="btn btn-outline-primary" href="{{ route('home') }}">Tìm chuyến khác</a></div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('vendor/qrcode/qrcodegen.js') }}"></script><script src="{{ asset('js/ticket-qr.js') }}"></script>
<script src="{{ asset('js/tickets.js') }}?v=20261016-3"></script>
@endpush
