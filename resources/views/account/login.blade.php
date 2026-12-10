@extends('layouts.app')
@section('content')

<section class="container-xl py-5">
<div class="row justify-content-center">
<div class="col-md-6 col-lg-5">
<div class="card-soft p-4 p-lg-5">
<h2 class="section-title">Chào mừng trở lại</h2>
<p class="text-muted">Đăng nhập để đặt vé và quản lý chuyến đi.</p>
<form method="post" action="{{ route('login.store') }}">@csrf<label class="form-label" for="email">Email</label>
<input id="email" type="email" name="email" class="form-control mb-3" value="{{ old('email') }}" autocomplete="username" required>
<label class="form-label" for="password">Mật khẩu</label>
<input id="password" type="password" name="password" class="form-control mb-4" autocomplete="current-password" required>
<button class="btn btn-brand w-100">Đăng nhập</button>
</form>
<div class="d-flex justify-content-between mt-3 small">
<a href="{{ route('register') }}">Tạo tài khoản</a>
<a href="{{ route('password.request') }}">Quên mật khẩu?</a>
</div>
</div>
</div>
</div>
</section>

@endsection
