<div class="booking-details">
    <div class="booking-stops">
        <div class="booking-stop"><span class="booking-detail-label">Điểm đón</span><strong>{{ $booking->diem_don_text ?: $booking->lichChay->tuyen->diem_di }}</strong>@if($booking->gio_don)<time datetime="{{ $booking->gio_don->toIso8601String() }}">{{ $booking->gio_don->format('H:i · d/m/Y') }}</time>@endif</div>
        <div class="booking-stop"><span class="booking-detail-label">Điểm trả</span><strong>{{ $booking->diem_tra_text ?: $booking->lichChay->tuyen->diem_den }}</strong>@if($booking->gio_tra)<time datetime="{{ $booking->gio_tra->toIso8601String() }}">{{ $booking->gio_tra->format('H:i · d/m/Y') }}</time>@endif</div>
    </div>
    <h3 class="booking-passengers-title">Danh sách hành khách</h3>
    <ul class="booking-passengers">
        @foreach($booking->chiTiets as $person)
        <li class="booking-passenger"><span class="booking-seat">Ghế {{ $person->ghe->so_ghe }}</span><div class="booking-person"><strong>{{ $person->ten_hanh_khach ?: $booking->nguoiDung->ho_ten }}</strong><span>{{ $person->sdt_hanh_khach ?: 'Chưa cập nhật số điện thoại' }}</span></div></li>
        @endforeach
    </ul>
</div>
