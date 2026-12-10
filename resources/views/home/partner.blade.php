@extends('layouts.app')
@section('content')
<section class="container-xl py-4">
<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card-soft p-4">
<h2 class="section-title">Hợp tác nhà xe</h2>
<p class="text-muted">Để lại thông tin nhà xe và nhu cầu hợp tác của bạn.</p>
<form method="post" action="{{ route('partner.store') }}">@csrf<label class="form-label" for="ho_ten">Họ tên</label>
<input id="ho_ten" name="ho_ten" class="form-control mb-3" maxlength="100" value="{{ old('ho_ten',$user->ho_ten??'') }}" required>
<label class="form-label" for="email">Email</label>
<input id="email" type="email" name="email" class="form-control mb-3" value="{{ old('email',$user->email??'') }}" required>
<label class="form-label" for="phone">Số điện thoại</label>
<input id="phone" name="phone" class="form-control mb-3" maxlength="20" value="{{ old('phone',$user->phone??'') }}">
<label for="noi_dung" class="form-label">Nội dung</label>
<textarea id="noi_dung" name="noi_dung" class="form-control mb-3" rows="5" minlength="10" maxlength="5000" required>{{ old('noi_dung') }}</textarea>
<button class="btn btn-brand">Gửi yêu cầu</button>
</form>
</div>
</div>
</div>
</section>
@endsection
