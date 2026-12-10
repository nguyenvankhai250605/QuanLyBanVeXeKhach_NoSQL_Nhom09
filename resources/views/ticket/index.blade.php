@extends('layouts.app')
@section('title', 'Vé của tôi - Vé Xe Khách')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/tickets.css') }}?v=20261016-3">
@endpush
@section('content')
<section class="container-xl my-tickets">
    <header class="tickets-heading">
        <div>
            <span class="tickets-eyebrow">HÀNH TRÌNH CỦA BẠN</span>
            <h1>Vé của tôi</h1>
            <p>Theo dõi chuyến đi, thanh toán và mã vé ở cùng một nơi.</p>
        </div>
        <a class="btn btn-brand" href="{{ route('home') }}">Đặt vé mới <span aria-hidden="true">↗</span></a>
    </header>

    <nav class="ticket-filters" aria-label="Lọc vé theo trạng thái">
        @foreach(['all'=>'Tất cả', 'pending'=>'Chờ thanh toán', 'paid'=>'Đã thanh toán', 'issued'=>'Đã phát hành vé', 'cancelled'=>'Đã hủy'] as $key=>$label)
            <a class="ticket-filter {{ $selectedStatus === $key ? 'is-active' : '' }}" href="{{ route('tickets.index', $key === 'all' ? [] : ['status'=>$key]) }}" @if($selectedStatus===$key) aria-current="page" @endif>
                {{ $label }} <span>{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>
    <p class="tickets-hint">Sau khi thanh toán thành công, hệ thống tự phát hành mã vé. Bạn có thể xem cả trạng thái thanh toán và trạng thái vé trên từng đơn.</p>
    <p class="ticket-copy-feedback" data-copy-feedback role="status" aria-live="polite"></p>

    <div class="tickets-grid">
        @forelse($items as $booking)
            @php($state = \App\Support\TicketStatus::describe($booking))
            <article class="journey-ticket ticket-{{ $state['key'] }}" aria-labelledby="booking-title-{{ $booking->id }}" data-ticket-status="{{ $state['key'] }}">
                <div class="journey-main">
                    <div class="journey-top">
                        <div><span class="ticket-meta-label">Mã đặt vé</span><strong class="booking-number">#{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</strong></div>
                        <span class="ticket-status status-{{ $state['key'] }}"><span aria-hidden="true"></span>{{ $state['label'] }}</span>
                    </div>
                    <h2 id="booking-title-{{ $booking->id }}" class="journey-route">{{ $booking->lichChay->tuyen->diem_di }} <span aria-hidden="true">→</span> {{ $booking->lichChay->tuyen->diem_den }}</h2>
                    <div class="journey-bus">{{ $booking->lichChay->xe->loai_xe }} <span aria-hidden="true">·</span> {{ $booking->lichChay->xe->bien_so }}</div>

                    <div class="journey-details">
                        <div><span class="ticket-meta-label">Ngày khởi hành</span><strong>{{ $booking->lichChay->ngay_khoi_hanh->format('d/m/Y') }}</strong></div>
                        <div><span class="ticket-meta-label">Giờ khởi hành</span><strong>{{ substr($booking->lichChay->gio_khoi_hanh, 0, 5) }}</strong></div>
                        <div class="journey-seats"><span class="ticket-meta-label">Ghế đã chọn</span><div class="ticket-seat-list">@foreach($booking->chiTiets as $detail)<span class="ticket-seat">{{ $detail->ghe->so_ghe }}</span>@endforeach</div></div>
                    </div>

                    @if(!$state['cancelled'])
                        <ol class="ticket-progress" aria-label="Tiến trình đặt vé">
                            <li class="is-done"><span aria-hidden="true">✓</span><b>Đã đặt vé</b></li>
                            <li class="{{ $state['paid'] ? 'is-done' : 'is-current' }}"><span aria-hidden="true">{{ $state['paid'] ? '✓' : '2' }}</span><b>Thanh toán</b></li>
                            <li class="{{ $state['issued'] ? 'is-done' : ($state['paid'] ? 'is-current' : '') }}"><span aria-hidden="true">{{ $state['issued'] ? '✓' : '3' }}</span><b>Phát hành vé</b></li>
                        </ol>
                    @else
                        <div class="ticket-cancel-note">{{ $booking->ly_do_huy ?: 'Đơn đã hủy' }}. Mã vé của đơn này không còn hiệu lực.</div>
                    @endif

                    <div class="ticket-payment-line"><span>Thanh toán</span><strong class="{{ $state['paid'] ? 'payment-done' : '' }}">{{ $state['paymentLabel'] }}</strong></div>
                    <div class="ticket-code-panel {{ $state['issued'] ? 'has-code' : '' }}">
                        <div><span class="ticket-meta-label">Mã vé</span>
                            @if($state['issued'])<strong class="ticket-code">{{ $booking->ve->ma_ve }}</strong>
                            @elseif($state['cancelled'])<span class="ticket-code-empty">Không còn hiệu lực</span>
                            @else<span class="ticket-code-empty">Chưa phát hành</span>@endif
                        </div>
                        @if($state['issued'])<button type="button" class="ticket-copy" data-copy-ticket="{{ $booking->ve->ma_ve }}" aria-label="Sao chép mã vé {{ $booking->ve->ma_ve }}">Sao chép</button>@endif
                    </div>
                </div>

                <div class="journey-footer">
                    <div class="ticket-total"><span class="ticket-meta-label">Tổng tiền · {{ $booking->chiTiets->count() }} ghế</span><strong>{{ number_format($booking->tong_tien, 0, ',', '.') }}<span>đ</span></strong></div>
                    <div class="ticket-actions">
                        @if(!$state['issued'])<a class="btn btn-outline-primary" href="{{ route('vnpay.check', $booking->id) }}">Kiểm tra VNPay</a>@endif
                        @if($state['canPay'])<a class="btn btn-brand" href="{{ route('payment', ['datVeId'=>$booking->id]) }}">Thanh toán</a>@endif
                        @if($state['issued'])<a class="btn btn-outline-primary" href="{{ route('payment.success', ['datVeId'=>$booking->id]) }}">Xem vé</a>@endif
                        @if($state['issued'] && $booking->lichChay->khoi_hanh_at->isPast())<a class="btn btn-outline-primary" href="{{ route('trip.detail',$booking->lich_chay_id).'#trip-reviews' }}">Đánh giá chuyến đi</a>@endif
                        @if($state['canCancel'])
                            <form method="post" action="{{ route('tickets.cancel', $booking->id) }}" onsubmit="return confirm('Bạn muốn hủy đơn #{{ $booking->id }}? Ghế sẽ được mở bán lại.');">@csrf<button class="btn ticket-cancel-button">Hủy vé</button></form>
                        @endif
                    </div>
                </div>
                <div class="journey-bottom"><span>Đặt lúc {{ $booking->created_at->format('H:i · d/m/Y') }}</span><span>{{ $state['cancelled'] ? 'Đã kết thúc đơn' : $state['tripLabel'] }}</span></div>
            </article>
        @empty
            <div class="tickets-empty">
                <span class="empty-ticket-symbol" aria-hidden="true">⌁</span>
                <h2>{{ $counts['all'] ? 'Chưa có vé ở trạng thái này' : 'Chuyến đi đầu tiên đang chờ bạn' }}</h2>
                <p>{{ $counts['all'] ? 'Chọn trạng thái khác để xem các đơn đặt vé của bạn.' : 'Tìm chuyến phù hợp, chọn chỗ ngồi và bắt đầu hành trình.' }}</p>
                <a class="btn btn-brand" href="{{ $counts['all'] ? route('tickets.index') : route('home') }}">{{ $counts['all'] ? 'Xem tất cả vé' : 'Tìm chuyến ngay' }}</a>
            </div>
        @endforelse
    </div>
    <div class="tickets-pagination">{{ $items->onEachSide(1)->links() }}</div>
</section>
@endsection
@push('scripts')
<script src="{{ asset('js/tickets.js') }}?v=20261016-3"></script>
@endpush
