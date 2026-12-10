@extends('layouts.app')
@section('content')
<section class="container-xl py-5">
<div class="row justify-content-center">
<div class="col-md-6">
<div class="card-soft p-4">
<h2 class="section-title">Thông tin cá nhân</h2>
<form method="post" action="{{ route('profile.update') }}">@csrf @method('PUT')<label class="form-label" for="ho_ten">Họ tên</label>
<input id="ho_ten" name="ho_ten" class="form-control mb-3" maxlength="100" value="{{ old('ho_ten',$user->ho_ten??'') }}" required>
<label class="form-label" for="email">Email</label>
<input id="email" type="email" name="email" class="form-control mb-3" value="{{ old('email',$user->email??'') }}" required>
<label class="form-label" for="phone">Số điện thoại</label>
<input id="phone" name="phone" class="form-control mb-3" maxlength="20" value="{{ old('phone',$user->phone??'') }}">
<button class="btn btn-brand">Lưu thay đổi</button>
</form>
<hr class="my-4"><h3 class="h5 fw-bold">Mã khôi phục tài khoản</h3><p class="small text-muted">{{ $user->recovery_code_hash ? 'Bạn đã có mã khôi phục. Nếu mất mã, hãy cấp lại bên dưới; mã cũ sẽ hết hiệu lực.' : 'Tài khoản chưa có mã khôi phục. Hãy cấp mã và lưu lại để dùng khi quên mật khẩu.' }}</p>
<form method="post" action="{{ route('recovery.regenerate') }}">@csrf<label class="form-label" for="current-password">Xác nhận mật khẩu hiện tại</label><input class="form-control mb-3" type="password" id="current-password" name="current_password" autocomplete="current-password" required><button class="btn btn-outline-primary">{{ $user->recovery_code_hash ? 'Cấp lại mã khôi phục' : 'Cấp mã khôi phục' }}</button></form>
</div>
</div>
</div>
</section>
@endsection
