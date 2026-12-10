@extends('layouts.admin')
@section('content')
<h2>Nhật ký hoạt động</h2>
<p class="text-muted">Tra cứu theo tài khoản và tháng; tối đa 200 sự kiện mới nhất. Thời gian hiển thị theo Việt Nam.</p>
<form method="get" class="row g-3 mb-4"><div class="col-md-6"><label class="d-block">Tài khoản<select class="form-select" name="user" required><option value="">Chọn tài khoản</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected(request('user')==$user->id)>#{{ $user->id }} · {{ $user->ho_ten }} · {{ $user->email }}</option>@endforeach</select></label></div><div class="col-md-3"><label>Tháng<input type="month" name="month" class="form-control" value="{{ $month }}" required></label></div><div class="col-md-3 align-self-end"><button class="btn btn-primary">Tra cứu</button></div></form>
@if(!$available)<div class="alert alert-warning">Chưa kết nối được kho nhật ký. Vui lòng thử lại.</div>@endif
<div class="table-responsive"><table class="table"><thead><tr><th>Thời gian</th><th>Thao tác</th><th>Mã đối tượng</th></tr></thead><tbody>@forelse($items as $entry)<tr><td>{{ \Carbon\Carbon::parse($entry['event_time'])->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s') }}</td><td>{{ $entry['action_type'] }}</td><td>{{ $entry['target_id'] }}</td></tr>@empty<tr><td colspan="3">Chưa có sự kiện hoặc chưa chọn tài khoản cần tra cứu.</td></tr>@endforelse</tbody></table></div>
@endsection
