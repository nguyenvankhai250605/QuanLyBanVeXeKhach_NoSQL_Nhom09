@extends('layouts.app')
@section('title','Lưu mã khôi phục - Vé Xe Khách')
@section('content')
<section class="container-xl py-5"><div class="row justify-content-center"><div class="col-md-8 col-lg-6"><div class="card-soft p-4 p-lg-5">
<span class="small text-primary fw-bold">BẢO VỆ TÀI KHOẢN</span><h1 class="h3 section-title mt-2">Lưu mã khôi phục của bạn</h1><p class="text-muted">{{ $message }}</p>
<div class="rounded border p-3 bg-light text-center"><code style="display:block;font-size:19px;line-height:1.8;overflow-wrap:anywhere" data-recovery-code>{{ $code }}</code></div>
<p class="small mt-3">Mã chỉ hiển thị một lần tại đây. Hãy sao chép và cất giữ riêng; không chia sẻ với người khác. Khi quên mật khẩu, bạn cần email và mã này để khôi phục tài khoản.</p>
<button class="btn btn-outline-primary w-100" type="button" data-copy-recovery>Sao chép mã khôi phục</button><p class="small text-success mt-2" role="status" data-copy-result></p>
<label class="d-flex gap-2 align-items-start small my-3"><input class="form-check-input mt-1" type="checkbox" data-recovery-saved>Tôi đã lưu mã khôi phục ở nơi an toàn.</label>
<a class="btn btn-brand w-100 disabled" aria-disabled="true" data-recovery-continue href="{{ auth()->check() ? route('profile') : route('login') }}">{{ auth()->check() ? 'Quay lại hồ sơ' : 'Tiếp tục đăng nhập' }}</a>
</div></div></div></section>
@endsection
@push('scripts')<script src="{{ asset('js/recovery-code.js') }}?v=20261016-6"></script>@endpush
