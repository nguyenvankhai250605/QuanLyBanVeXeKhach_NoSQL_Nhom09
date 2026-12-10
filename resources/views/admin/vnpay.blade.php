@extends('layouts.admin')
@section('content')
<h1>Thanh toán VNPAY Sandbox</h1>
<p class="text-muted">Mỗi đơn hiển thị một dòng. Mở chi tiết để xem lịch sử thanh toán và xử lý hoàn tiền.</p>
<div class="card p-3"><div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Đơn / Khách</th><th>Tuyến xe</th><th>Giá trị đơn</th><th>Trạng thái xử lý</th><th>Lịch sử thanh toán</th><th>Xử lý</th></tr></thead><tbody>
@forelse($items as $booking)
@php($a=$booking->vnpayAttempts->sortByDesc(fn($item)=>$item->adminPriority()*1000000000+$item->id)->first())
<tr data-booking-id="{{ $booking->id }}">
<td><strong>#{{ $booking->id }}</strong><br><small>{{ $booking->nguoiDung->ho_ten }}</small></td>
<td>{{ $booking->lichChay->tuyen->diem_di }} → {{ $booking->lichChay->tuyen->diem_den }}</td>
<td class="text-nowrap">{{ number_format($booking->tong_tien,0,',','.') }}đ</td>
<td><strong>{{ $a->adminStatusLabel() }}</strong>@if($a->refund)<div class="small text-muted">Số tiền hoàn: {{ number_format($a->refund->amount,0,',','.') }}đ</div>@elseif($a->review_reason)<div class="small text-muted">{{ $a->review_reason }}</div>@endif</td>
<td>{{ $booking->vnpayAttempts->count() }} lần thanh toán<div class="small text-muted">Gần nhất: {{ $booking->vnpayAttempts->max('created_at')->format('d/m/Y H:i') }}</div></td>
<td><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.vnpay.show',$a->id) }}">Chi tiết</a></td>
</tr>
@empty<tr><td colspan="6">Chưa có yêu cầu VNPAY.</td></tr>@endforelse
</tbody></table></div>{{ $items->onEachSide(1)->links() }}</div>
@endsection
