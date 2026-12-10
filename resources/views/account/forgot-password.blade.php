@extends('layouts.app')
@section('title','Quên mật khẩu - Vé Xe Khách')
@section('content')
<section class="container-xl py-5"><div class="row justify-content-center"><div class="col-md-7 col-lg-5"><div class="card-soft p-4 p-lg-5">
<span class="small text-primary fw-bold">KHÔI PHỤC TÀI KHOẢN</span><h1 class="h3 section-title mt-2">Tạo mật khẩu mới</h1><p class="text-muted small">Sử dụng email đã đăng ký và mã khôi phục bạn đã lưu. Không cần nhận email hay nhập mã OTP.</p>
<form method="post" action="{{ route('password.update') }}">@csrf
<label class="form-label" for="email">Email đã đăng ký</label><input class="form-control mb-3" id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>
<label class="form-label" for="recovery-code">Mã khôi phục</label><input class="form-control mb-2 font-monospace" id="recovery-code" name="recovery_code" maxlength="100" autocomplete="off" spellcheck="false" placeholder="XXXX-XXXX-XXXX-XXXX-XXXX-XXXX-XXXX-XXXX" required><p class="small text-muted mb-3">Mã được cấp khi đăng ký hoặc tại mục Thông tin cá nhân.</p>
<label class="form-label" for="password">Mật khẩu mới</label><input class="form-control mb-3" id="password" type="password" name="password" minlength="8" maxlength="100" autocomplete="new-password" required>
<label class="form-label" for="password-confirmation">Nhập lại mật khẩu mới</label><input class="form-control mb-4" id="password-confirmation" type="password" name="password_confirmation" minlength="8" maxlength="100" autocomplete="new-password" required>
<button class="btn btn-brand w-100">Đặt lại mật khẩu</button></form><p class="small text-muted mt-3 mb-0">Nếu mất cả mật khẩu và mã khôi phục, vui lòng liên hệ quản trị viên để được hỗ trợ xác minh tài khoản.</p><a class="d-block text-center small mt-4" href="{{ route('login') }}">← Quay lại đăng nhập</a>
</div></div></div></section>
@endsection
