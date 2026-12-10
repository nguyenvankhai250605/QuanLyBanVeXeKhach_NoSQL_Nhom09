@extends('layouts.admin')
@section('content')

<div class="page-header mb-4">
<h1>Tổng quan</h1>
<p class="text-muted">Theo dõi hoạt động đặt vé hôm nay · {{ now()->format('d/m/Y') }}</p>
</div>
<div class="row g-3 mb-4">
@foreach([['Doanh thu hôm nay',number_format($revenueToday,0,',','.').'đ'],['Đơn mới hôm nay',$newBookings],['Chờ thanh toán hôm nay',$pendingToday],['Tuyến / Xe hoạt động',$activeRoutes.' / '.$activeBuses]] as [$label,$value])<div class="col-md-6 col-xl-3">
<div class="card p-4 h-100">
<div class="text-muted">{{ $label }}</div>
<div class="fs-3 fw-bold mt-2">{{ $value }}</div>
</div>
</div>@endforeach</div>
<div class="card p-4">
<h4 class="mb-3">Đơn đặt vé gần đây</h4>
<div class="table-responsive">
<table class="table align-middle">
<thead>
<tr>
<th>Mã đơn</th>
<th>Khách hàng</th>
<th>Tuyến</th>
<th>Ngày đi</th>
<th>Tổng tiền</th>
<th>Trạng thái</th>
</tr>
</thead>
<tbody>@forelse($recent as $b)<tr>
<td>#{{ $b->id }}</td>
<td>{{ $b->nguoiDung->ho_ten }}</td>
<td>{{ $b->lichChay->tuyen->ten_tuyen }}</td>
<td>{{ $b->lichChay->ngay_khoi_hanh->format('d/m/Y') }}</td>
<td>{{ number_format($b->tong_tien,0,',','.') }}đ</td>
<td>{{ ['Paid'=>'Đã thanh toán','Pending'=>'Chờ thanh toán','Cancelled'=>'Đã hủy'][$b->trang_thai]??$b->trang_thai }}</td>
</tr>@empty<tr>
<td colspan="6">Chưa có đơn đặt vé.</td>
</tr>@endforelse</tbody>
</table>
</div>
</div>

@endsection
