<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Vé Xe Khách - Đặt vé trực tuyến')</title>
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/vexe.css') }}?v=20261118-1">
<link rel="stylesheet" href="{{ asset('css/pagination.css') }}?v=20261016-2">
<style>body{font-family:Inter,'Segoe UI',sans-serif}.seat input:checked+span{background:#4361ee;color:#fff}.seat{cursor:pointer;min-width:0;margin:0;width:100%}.seat span{width:100%}.seat.seat-booked{cursor:not-allowed}.seat-map{display:grid;grid-template-columns:repeat(4,minmax(45px,1fr));gap:12px;max-width:440px}.seat span{display:block;border-radius:10px;padding:8px}.seat input{display:block;position:absolute;opacity:0;width:1px;height:1px}.seat:focus-within{outline:3px solid #4361ee}.seat-available{background:#eef0fd;color:#3d4263}.seat-booked{background:#d8dce5;color:#7b809a}.seat-selected{background:#4361ee;color:#fff}.alert{overflow-wrap:anywhere}form.inline{display:inline-block}nav .dropdown-menu{font-size:14px}</style>
@stack('styles')<link rel="stylesheet" href="{{ asset('css/notifications.css') }}?v=20261016-5">
<script src="{{ asset('js/notifications.js') }}?v=20261016-5" defer></script>
<link rel="icon" type="image/jpeg" href="{{ asset('images/brand-logo.jpg') }}?v=20261022">
<link rel="apple-touch-icon" href="{{ asset('images/brand-logo.jpg') }}?v=20261022">
<link rel="stylesheet" href="{{ asset('css/branding.css') }}?v=20261022">
</head>
<body>
<div class="app-shell">
<nav class="navbar navbar-expand-lg navbar-vexe sticky-top">
<div class="container-xl">
<a class="navbar-brand d-flex align-items-center" href="{{ route('home') }}">
<img class="brand-logo brand-logo-nav" src="{{ asset('images/brand-logo.jpg') }}" alt="Logo Vé Xe Khách" width="48" height="48">
<span>Vé Xe Khách</span>
</a>
<button class="navbar-toggler bg-white" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Mở menu">
<span class="navbar-toggler-icon">
</span>
</button>
<div class="collapse navbar-collapse" id="mainNav">
<div class="navbar-nav ms-lg-4 gap-lg-2">
<a class="nav-link" href="{{ route('home') }}">Tìm chuyến</a>
<a class="nav-link" href="{{ route('journeys.index') }}">Gợi ý hành trình</a>
@auth<a class="nav-link" href="{{ route('trips.recent') }}">Vừa xem</a>@endauth
<a class="nav-link" href="{{ route('news.index') }}">Tin tức</a>
<a class="nav-link" href="{{ route('contact') }}">Liên hệ</a>
<a class="nav-link" href="{{ route('partner') }}">Hợp tác nhà xe</a>
@auth <a class="nav-link" href="{{ route('tickets.index') }}">Vé của tôi</a> @endauth
</div>
<div class="ms-auto d-flex gap-2 align-items-center mt-3 mt-lg-0">
@guest <a class="btn btn-soft btn-sm" href="{{ route('login') }}">Đăng nhập</a>
<a class="btn btn-brand btn-sm" href="{{ route('register') }}">Đăng ký</a>
@else <div class="dropdown">
<button class="btn btn-soft btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Xin chào, {{ auth()->user()->ho_ten }}</button>
<ul class="dropdown-menu dropdown-menu-end">
<li>
<a class="dropdown-item" href="{{ route('profile') }}">Chỉnh sửa thông tin</a>
</li>
@if(auth()->user()->role==='Admin')<li>
<a class="dropdown-item" href="{{ route('admin.dashboard') }}">Quản trị hệ thống</a>
</li>
@elseif(auth()->user()->role==='Staff')<li>
<a class="dropdown-item" href="{{ route('lichchay.index') }}">Quản lý lịch chạy</a>
</li>@endif
<li>
<hr class="dropdown-divider">
</li>
<li>
<form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger">Đăng xuất</button>
</form>
</li>
</ul>
</div>@endguest
</div>
</div>
</div>
</nav>
<main>@include('partials.messages') @yield('content')</main>
<footer class="footer mt-5">
<div class="container-xl d-flex flex-column flex-md-row justify-content-between gap-3">
<div>
<div class="footer-brand"><img class="brand-logo brand-logo-footer" src="{{ asset('images/brand-logo.jpg') }}" alt="Logo Vé Xe Khách" width="64" height="64" loading="lazy"><div><h5 class="fw-black mb-1">Vé Xe Khách</h5><span class="footer-brand-tagline">Đi muôn nơi - Kết nối mọi hành trình</span></div></div>
<div>Đặt vé nhanh, chọn ghế dễ dàng, quản lý vé trực tuyến.</div>
</div>
<div class="text-md-end">Hotline: 1900 8888<br>Email: support@vexe.local</div>
</div>
</footer>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}">
</script>
<script src="{{ asset('js/vexe.js') }}?v=20261023-ops">
</script>@stack('scripts')
</body>
</html>
