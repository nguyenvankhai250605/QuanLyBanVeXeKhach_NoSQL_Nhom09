@extends('layouts.admin')
@section('content')
@php($a=$attempt)
@php($refund=$a->refund)
@php($refundLabels=['Sending'=>'Đang xử lý','Processing'=>'Đang xử lý','Unknown'=>'Cần kiểm tra','Rejected'=>'Bị từ chối','Succeeded'=>'Đã hoàn tiền'])
@php($canRefund=in_array($a->status,['Succeeded','Review'],true) && $a->transaction_no && $a->paid_at && ($a->status==='Review' || $a->booking->trang_thai==='Cancelled'))
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h1 class="h3 mb-1">Thanh toán và hoàn tiền · Đơn #{{ $a->dat_ve_id }}</h1><p class="text-muted mb-0">VNPay Sandbox · Hồ sơ thanh toán và đối soát</p></div><a class="btn btn-outline-primary" href="{{ route('admin.vnpay') }}">Danh sách giao dịch</a></div>
<div class="row g-3">
<div class="col-12 col-lg-7">
<section class="card p-4 mb-3"><h2 class="h5">Thông tin thanh toán</h2>
<dl class="row mb-0" style="overflow-wrap:anywhere">
<dt class="col-sm-4">Khách hàng</dt><dd class="col-sm-8">{{ $a->booking->nguoiDung->ho_ten }}<br><small>{{ $a->booking->nguoiDung->email }}</small></dd>
<dt class="col-sm-4">Tuyến xe</dt><dd class="col-sm-8">{{ $a->booking->lichChay->tuyen->diem_di }} → {{ $a->booking->lichChay->tuyen->diem_den }}</dd>
<dt class="col-sm-4">Mã yêu cầu</dt><dd class="col-sm-8">{{ $a->reference }}</dd>
<dt class="col-sm-4">Giao dịch VNPay</dt><dd class="col-sm-8">{{ $a->transaction_no ?: '—' }}</dd>
<dt class="col-sm-4">Số tiền</dt><dd class="col-sm-8 fw-bold">{{ number_format($a->amount,0,',','.') }}đ</dd>
<dt class="col-sm-4">Thanh toán gốc</dt><dd class="col-sm-8">{{ ['Pending'=>'Chờ xác nhận','Succeeded'=>'Thành công','Failed'=>'Không thành công','Review'=>'Cần đối soát'][$a->status] ?? $a->status }}</dd>
<dt class="col-sm-4">Thời điểm thanh toán</dt><dd class="col-sm-8">{{ $a->paid_at?->format('d/m/Y H:i:s') ?: '—' }}</dd>
<dt class="col-sm-4">Lý do đối soát</dt><dd class="col-sm-8">{{ $a->review_reason ?: '—' }}</dd>
</dl></section>
<section class="card p-4 mb-3"><details><summary class="fw-semibold">Lịch sử thanh toán của đơn ({{ $a->booking->vnpayAttempts->count() }} lần)</summary>
<p class="small text-muted mt-2">Đang xem yêu cầu {{ $a->reference }}. Chọn một lần thanh toán để xem thông tin và xử lý tương ứng.</p>
<div class="table-responsive"><table class="table align-middle small"><thead><tr><th>Thời điểm / Mã yêu cầu</th><th>Kết quả</th><th></th></tr></thead><tbody>
@foreach($a->booking->vnpayAttempts->sortByDesc('id') as $history)
<tr><td>{{ $history->created_at->format('d/m/Y H:i:s') }}<br><span style="overflow-wrap:anywhere">{{ $history->reference }}</span></td><td>{{ $history->adminStatusLabel() }}</td><td>@if($history->id===$a->id)<span class="badge text-bg-secondary">Đang xem</span>@else<a href="{{ route('admin.vnpay.show',$history->id) }}">Xem lần này</a>@endif</td></tr>
@endforeach
</tbody></table></div></details></section>
</div>
<div class="col-12 col-lg-5">
<section class="card p-4">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h2 class="h5 mb-0">Xử lý hoàn tiền</h2><span class="badge text-bg-{{ $refund?->status==='Succeeded' ? 'success' : ($refund?->status==='Rejected' ? 'danger' : 'secondary') }}">{{ $refund ? ($refundLabels[$refund->status] ?? $refund->status) : ($canRefund ? 'Chờ xử lý' : 'Chưa đủ điều kiện hoàn') }}</span></div>
<p class="mb-3">Số tiền hoàn toàn bộ: <strong>{{ number_format($refund?->amount ?? $a->amount,0,',','.') }}đ</strong></p>
@if($refund)
<p><strong>Lý do:</strong> {{ $refund->reason }}</p>
<p class="text-muted">{{ $refund->last_message }}</p>
<p class="small text-muted">Gửi yêu cầu: {{ $refund->created_at->format('d/m/Y H:i:s') }}<br>Tra cứu gần nhất: {{ $refund->last_checked_at?->format('d/m/Y H:i:s') ?: 'Chưa tra cứu' }}</p>
@if(in_array($refund->status,['Sending','Processing','Unknown'],true))<p class="small">Tra cứu chỉ lấy kết quả từ VNPay. Có thể tra cứu lại sau ít nhất 60 giây; hệ thống chỉ ghi nhận đã hoàn tiền khi nhận được kết quả xác nhận hợp lệ.</p>@endif
@if($refund->completed_at)<p class="small">Hoàn tất lúc {{ $refund->completed_at->format('d/m/Y H:i:s') }}</p>@endif
<details class="mb-3"><summary>Thông tin yêu cầu hoàn tiền</summary><dl class="mt-2 mb-0 small" style="overflow-wrap:anywhere"><dt>Mã trạng thái VNPay đã ghi nhận</dt><dd>{{ $refund->transaction_status ?: 'Chưa có' }}</dd><dt>Mã phản hồi API đã ghi nhận</dt><dd>{{ $refund->response_code ?: 'Chưa có' }}</dd><dt>Mã yêu cầu hoàn</dt><dd>{{ $refund->request_id }}</dd><dt>Mã giao dịch hoàn VNPay</dt><dd>{{ $refund->transaction_no ?: '—' }}</dd></dl></details>
@if($refund->status!=='Succeeded')<form method="post" action="{{ route('admin.vnpay.refund.check',$a->id) }}">@csrf<button class="btn btn-outline-primary">Tra cứu kết quả</button></form>@endif
@elseif($canRefund)
<p class="small text-muted">Đơn chưa được cấp vé sẽ được hủy khi tạo yêu cầu hoàn tiền.</p>
<form method="post" action="{{ route('admin.vnpay.refund',$a->id) }}" onsubmit="const button=this.querySelector('button'); if(button.disabled)return false; if(!confirm('Gửi yêu cầu hoàn toàn bộ {{ number_format($a->amount,0,',','.') }}đ qua VNPay?'))return false; button.disabled=true; button.textContent='Đang gửi…';">@csrf
<label for="refund-reason" class="form-label">Lý do hoàn tiền</label><textarea class="form-control mb-3" id="refund-reason" name="reason" rows="3" minlength="5" maxlength="180" required>{{ old('reason') }}</textarea><button class="btn btn-danger">Yêu cầu hoàn tiền</button></form>
@else<p class="text-muted">Chỉ hoàn giao dịch đã xác nhận thanh toán. Với đơn đã phát hành vé, cần hủy đơn trước khi yêu cầu hoàn tiền.</p>@endif
<hr class="my-4">
<form method="post" action="{{ route('admin.vnpay.case',$a->id) }}">@csrf
<label class="form-label" for="admin-note">Ghi chú quản trị viên</label><textarea class="form-control mb-3" rows="3" id="admin-note" name="admin_note" maxlength="2000">{{ old('admin_note',$a->admin_note) }}</textarea><button class="btn btn-outline-secondary">Lưu ghi chú</button>
</form>
<details class="mt-4"><summary class="fw-semibold">Lịch sử xử lý ({{ $a->events->count() }})</summary>
@forelse($a->events as $event)<div class="py-3 border-bottom" style="overflow-wrap:anywhere"><div class="small text-muted">{{ $event->created_at->format('d/m/Y H:i:s') }} · {{ $event->actor?->ho_ten ?: 'Hệ thống' }}</div><p class="mb-0">{{ $event->description }}</p></div>@empty<p class="text-muted mt-2 mb-0">Chưa có thao tác xử lý.</p>@endforelse
</details>
</section></div></div>
@endsection
