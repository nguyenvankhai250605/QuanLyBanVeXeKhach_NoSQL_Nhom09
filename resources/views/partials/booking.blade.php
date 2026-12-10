<h4 class="section-title">Thông tin đơn #{{ $booking->id }}</h4>
<div class="mt-3">
<b>{{ $booking->lichChay->tuyen->ten_tuyen }}</b>
<p class="text-muted">{{ $booking->lichChay->ngay_khoi_hanh->format('d/m/Y') }} · {{ substr($booking->lichChay->gio_khoi_hanh,0,5) }}</p>
<p>Ghế: @foreach($booking->chiTiets as $c)<span class="badge text-bg-primary">{{ $c->ghe->so_ghe }}</span> @endforeach</p>
<p>Trạng thái: <b>{{ ['Pending'=>'Chờ thanh toán','Paid'=>'Đã thanh toán','Cancelled'=>'Đã hủy'][$booking->trang_thai]??$booking->trang_thai }}</b>
</p>
</div>
<hr>
<div class="d-flex justify-content-between">
<b>Tổng tiền</b>
<span class="price">{{ number_format($booking->tong_tien,0,',','.') }}đ</span>
</div>
