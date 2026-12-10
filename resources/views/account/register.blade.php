@extends('layouts.app')
@section('content')
<section class="container-xl py-5">
<div class="row justify-content-center">
<div class="col-md-6">
<div class="card-soft p-4">
<h2 class="section-title">Tạo tài khoản</h2>
<form method="post" action="{{ route('register.store') }}">@csrf<label class="form-label" for="ho_ten">Họ tên</label>
<input id="ho_ten" name="ho_ten" class="form-control mb-3" maxlength="100" value="{{ old('ho_ten',$user->ho_ten??'') }}" required>
<label class="form-label" for="email">Email</label>
<input id="email" type="email" name="email" class="form-control mb-3" value="{{ old('email',$user->email??'') }}" required>
<label class="form-label" for="phone">Số điện thoại</label>
<input id="phone" name="phone" class="form-control mb-3" maxlength="20" value="{{ old('phone',$user->phone??'') }}">
<label class="form-label" for="password">Mật khẩu (ít nhất 8 ký tự)</label>
<input id="password" type="password" name="password" class="form-control mb-3" minlength="8" autocomplete="new-password" required>
<label class="form-label" for="confirm">Nhập lại mật khẩu</label>
<input id="confirm" type="password" name="password_confirmation" class="form-control mb-4" autocomplete="new-password" required>
<button class="btn btn-brand w-100">Đăng ký</button>
</form>
<p class="mt-3 mb-0">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a>
</p>
</div>
</div>
</div>
</section>
@endsection
