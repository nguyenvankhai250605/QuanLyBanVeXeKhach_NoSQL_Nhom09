@extends('layouts.app')
@section('title', 'Xác nhận thanh toán - Vé Xe Khách')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/checkout.css') }}?v=20261022-7">
<link rel="stylesheet" href="{{ asset('css/booking-details.css') }}?v=20261023-1">
@endpush
@section('content')
@php($paymentState = \App\Support\TicketStatus::describe($booking))
<section class="container-xl checkout-page">
    <a class="checkout-back" href="{{ route('tickets.index') }}">← Vé của tôi</a>
    <header class="checkout-heading"><div><span class="checkout-eyebrow">HOÀN TẤT ĐẶT VÉ</span><h1>Xác nhận chuyến đi của bạn</h1><p>Kiểm tra thông tin chuyến và chọn phương thức thanh toán.</p></div><span class="checkout-order">Đơn #{{ str_pad($booking->id,5,'0',STR_PAD_LEFT) }}</span></header>
    <ol class="checkout-steps" aria-label="Tiến trình đặt vé"><li class="is-done"><span>✓</span>Chọn chuyến & ghế</li><li class="is-current"><span>2</span>Thanh toán</li><li><span>3</span>Nhận mã vé</li></ol>
    <div class="checkout-demo"><span class="demo-dot" aria-hidden="true"></span><div><strong>VNPAY Sandbox</strong><span>Thanh toán trực tuyến qua cổng VNPAY. Kết quả thanh toán được cập nhật vào đơn đặt vé.</span></div></div>

    @if(!app(\App\Services\VnpayGateway::class)->configured())<div class="alert alert-warning small">VNPAY Sandbox chưa được cấu hình. Vui lòng liên hệ quản trị viên.</div>@endif
    @if($booking->trang_thai==='Pending' && $booking->het_han_luc)<div class="alert alert-warning">Thời gian giữ ghế còn lại: <strong data-hold-until="{{ $booking->het_han_luc->toIso8601String() }}"></strong>. Hết hạn, ghế sẽ được trả lại.</div>@endif
    <form method="post" action="{{ route('payment.store') }}" class="checkout-grid" data-checkout-form>
        @csrf<input type="hidden" name="dat_ve_id" value="{{ $booking->id }}">
        <div class="checkout-main">
            <section class="checkout-card">
                <div class="checkout-card-heading"><span class="checkout-section-number">01</span><h2>Thông tin chuyến đi</h2></div>
                <div class="checkout-route"><strong>{{ $booking->lichChay->tuyen->diem_di }}</strong><span aria-hidden="true">→</span><strong>{{ $booking->lichChay->tuyen->diem_den }}</strong></div>
                <p class="checkout-bus">{{ $booking->lichChay->xe->loai_xe }} · {{ $booking->lichChay->xe->bien_so }}</p>
                <div class="checkout-trip-details"><div><span>Ngày khởi hành</span><b>{{ $booking->lichChay->ngay_khoi_hanh->format('d/m/Y') }}</b></div><div><span>Giờ khởi hành</span><b>{{ substr($booking->lichChay->gio_khoi_hanh,0,5) }}</b></div><div><span>Ghế đã chọn</span><div class="checkout-seats">@foreach($booking->chiTiets as $detail)<b>{{ $detail->ghe->so_ghe }}</b>@endforeach</div></div></div>
            </section>
            <section class="checkout-card">
                <div class="checkout-card-heading"><span class="checkout-section-number">02</span><h2>Điểm đón trả & hành khách</h2></div>
                @include('partials.passengers')
            </section>
            <section class="checkout-card">
                <div class="checkout-card-heading"><span class="checkout-section-number">03</span><h2>Thông tin người đặt</h2></div>
                <div class="checkout-customer"><div><span>Họ và tên</span><strong>{{ $customer->ho_ten }}</strong></div><div><span>Email</span><strong>{{ $customer->email }}</strong></div><div><span>Số điện thoại</span><strong>{{ $customer->phone ?: 'Chưa cập nhật' }}</strong></div></div>
            </section>
            <section class="checkout-card">
                <div class="checkout-card-heading"><span class="checkout-section-number">04</span><h2>Phương thức thanh toán</h2></div>
                @if($paymentState['canPay'])
                <fieldset class="payment-methods"><legend class="visually-hidden">Chọn phương thức thanh toán</legend>
                    @foreach(array_filter(['VNPAY'=>['V','VNPAY Sandbox','Thanh toán trực tuyến','vnpay'], 'Demo'=>config('vnpay.allow_simulation')?['D','Thanh toán nội bộ','Ghi nhận thanh toán trong hệ thống','bank']:null]) as $value=>$method)
                    <label class="payment-choice"><input type="radio" name="provider" value="{{ $value }}" data-method-name="{{ $method[1] }}" @checked(old('provider','VNPAY')===$value) required><span class="payment-choice-content"><span class="method-mark method-{{ $method[3] }}" aria-hidden="true">{{ $method[0] }}</span><span class="method-description"><strong>{{ $method[1] }}</strong><small>{{ $method[2] }}</small></span><span class="method-check" aria-hidden="true"></span></span></label>
                    @endforeach
                </fieldset>
                @elseif($paymentState['issued'])<p class="checkout-state-note is-success">Đơn đã thanh toán và có mã vé. Bạn có thể mở vé ở phần bên cạnh.</p>
                @elseif($paymentState['cancelled'])<p class="checkout-state-note">Đơn đã hủy, không thể tiếp tục thanh toán.</p>
                @else<p class="checkout-state-note">Đơn này hiện không thể thanh toán. Vui lòng kiểm tra lại trong Vé của tôi.</p>@endif
            </section>
        </div>
        <aside class="checkout-summary checkout-card">
            <span class="checkout-eyebrow">TÓM TẮT ĐẶT VÉ</span><h2>Chi tiết thanh toán</h2>
            <div class="summary-route">{{ $booking->lichChay->tuyen->ten_tuyen }}</div><p class="summary-date">{{ $booking->lichChay->ngay_khoi_hanh->format('d/m/Y') }} · {{ substr($booking->lichChay->gio_khoi_hanh,0,5) }}</p>
            <dl class="checkout-price-lines"><div><dt>Số ghế</dt><dd>{{ $booking->chiTiets->count() }}</dd></div><div><dt>Tiền vé</dt><dd>{{ number_format($booking->tong_tien,0,',','.') }}đ</dd></div><div><dt>Trạng thái</dt><dd class="summary-status">{{ $paymentState['label'] }}</dd></div>@if($paymentState['canPay'])<div><dt>Phương thức</dt><dd data-selected-method>VNPAY Sandbox</dd></div>@endif</dl>
            <div class="checkout-total"><span>Tổng thanh toán</span><strong>{{ number_format($booking->tong_tien,0,',','.') }}<small>đ</small></strong></div>
            @if($paymentState['canPay'])<button class="btn btn-brand checkout-submit" type="submit" data-checkout-submit>Tiếp tục đến VNPAY Sandbox <span aria-hidden="true">→</span></button><p class="checkout-confirm-help">Vé chỉ được phát hành khi hệ thống nhận được xác nhận thanh toán hợp lệ.</p>
            @elseif($paymentState['issued'])<a class="btn btn-brand checkout-submit" href="{{ route('payment.success',['datVeId'=>$booking->id]) }}">Xem vé đã phát hành</a>@endif
            <a class="checkout-secondary" href="{{ route('tickets.index') }}">Quay lại vé của tôi</a>
        </aside>
    </form>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/checkout.js') }}?v=20261023-9"></script><script src="{{ asset('js/hold-timer.js') }}"></script>
@endpush
