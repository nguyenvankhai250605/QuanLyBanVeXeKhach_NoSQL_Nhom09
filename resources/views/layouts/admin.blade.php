<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ auth()->user()->role === 'Admin' ? 'Quản trị' : 'Nhân viên' }} - Vé Xe Khách</title>
<script>
// Apply both themes before painting to avoid a light flash on page changes.
try {
    const theme = localStorage.getItem('vexe-theme') === 'dark' ? 'dark' : 'light';
    document.documentElement.dataset.theme = theme;
    document.documentElement.dataset.bsTheme = theme;
} catch (error) {
    document.documentElement.dataset.theme = 'light';
    document.documentElement.dataset.bsTheme = 'light';
}
</script>
<link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=20261027-1">
<link rel="stylesheet" href="{{ asset('css/pagination.css') }}?v=20261016-2">
<script src="{{ asset('js/admin.js') }}?v=20261016-4" defer></script>
<link rel="stylesheet" href="{{ asset('css/notifications.css') }}?v=20261016-5">
<script src="{{ asset('js/notifications.js') }}?v=20261016-5" defer></script>
<link rel="icon" type="image/jpeg" href="{{ asset('images/brand-logo.jpg') }}?v=20261022">
<link rel="apple-touch-icon" href="{{ asset('images/brand-logo.jpg') }}?v=20261022">
<link rel="stylesheet" href="{{ asset('css/branding.css') }}?v=20261022">
<link rel="stylesheet" href="{{ asset('css/operations.css') }}?v=20261026-1">
</head>
<body>
<aside class="sidebar" id="sidebar">
<div class="sidebar-brand">
<img class="brand-logo brand-logo-admin" src="{{ asset('images/brand-logo.jpg') }}" alt="Logo Vé Xe Khách" width="40" height="40">
<div class="brand-text">Vé Xe Khách<br>
<small>{{ auth()->user()->role === 'Admin' ? 'Quản trị hệ thống' : 'Khu vực nhân viên' }}</small>
</div>
</div>
<nav class="sidebar-nav">
@if(auth()->user()->role==='Admin')<a class="nav-item {{ request()->routeIs('admin.dashboard')?'active':'' }}" href="{{ route('admin.dashboard') }}">📊 <span class="nav-label">Tổng quan</span>
</a>@endif
<a class="nav-item {{ request()->routeIs('lichchay.*','operations.manifest')?'active':'' }}" href="{{ route('lichchay.index') }}">🚌 <span class="nav-label">{{ auth()->user()->role === 'Admin' ? 'Lịch chạy' : 'Chuyến đi và soát vé' }}</span>
</a>
<a class="nav-item {{ request()->routeIs('tuyen.*')?'active':'' }}" href="{{ route('tuyen.index') }}">🗺 <span class="nav-label">{{ auth()->user()->role === 'Admin' ? 'Tuyến xe' : 'Tra cứu tuyến xe' }}</span>
</a>
@if(auth()->user()->role==='Admin')<a class="nav-item {{ request()->routeIs('admin.users')?'active':'' }}" href="{{ route('admin.users') }}">👤 <span class="nav-label">Người dùng</span>
</a>@endif
@if(auth()->user()->role==='Admin')<a class="nav-item {{ request()->routeIs('admin.news.*')?'active':'' }}" href="{{ route('admin.news.index') }}">📰 <span class="nav-label">Quản lý tin tức</span></a>@endif
@if(auth()->user()->role==='Admin')<a class="nav-item {{ request()->routeIs('admin.vnpay','admin.vnpay.*')?'active':'' }}" href="{{ route('admin.vnpay') }}">₫ <span class="nav-label">Thanh toán VNPAY</span></a>@endif
@if(auth()->user()->role==='Admin')
<a class="nav-item {{ request()->routeIs('admin.buses*')?'active':'' }}" href="{{ route('admin.buses') }}">🚌 <span class="nav-label">Xe và sơ đồ ghế</span></a>
<a class="nav-item {{ request()->routeIs('admin.points*')?'active':'' }}" href="{{ route('admin.points') }}">📍 <span class="nav-label">Điểm đón trả</span></a>
<a class="nav-item {{ request()->routeIs('admin.contacts*')?'active':'' }}" href="{{ route('admin.contacts') }}">✉ <span class="nav-label">Liên hệ và hợp tác</span></a>
<a class="nav-item {{ request()->routeIs('admin.reports*')?'active':'' }}" href="{{ route('admin.reports') }}">▥ <span class="nav-label">Báo cáo</span></a>
@endif
@if(auth()->user()->role==='Admin')
<a class="nav-item {{ request()->routeIs('admin.network*')?'active':'' }}" href="{{ route('admin.network') }}">⌘ <span class="nav-label">Mạng lưới tuyến</span></a>
<a class="nav-item {{ request()->routeIs('admin.nosql')?'active':'' }}" href="{{ route('admin.nosql') }}">▦ <span class="nav-label">Dữ liệu NoSQL</span></a>
<a class="nav-item {{ request()->routeIs('admin.activity')?'active':'' }}" href="{{ route('admin.activity') }}">◷ <span class="nav-label">Nhật ký hoạt động</span></a>
@endif
<div class="nav-section-label">LIÊN KẾT NHANH</div>
<a class="nav-item" href="{{ route('news.index') }}" target="_blank" rel="noopener noreferrer">📰 <span class="nav-label">Xem tin tức ↗</span></a>
<a class="nav-item" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">⌂ <span class="nav-label">Xem website ↗</span></a>
</nav>
<div class="sidebar-footer">
<form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="nav-item danger admin-logout" aria-label="Đăng xuất" data-tip="Đăng xuất"><svg class="admin-logout-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 4H4v16h5M14 8l4 4-4 4M8 12h10" stroke-linecap="round" stroke-linejoin="round"/></svg><span class="nav-label">Đăng xuất</span></button>
</form>
</div>
</aside>
<button class="toggle-btn" id="sidebar-toggle" aria-label="Thu gọn menu">☰</button>
<header class="topbar" id="topbar">
<b class="topbar-brand">Vé Xe Khách</b>
<button id="theme-toggle" type="button" class="btn btn-outline-secondary theme-toggle ms-auto" aria-label="Bật giao diện tối" aria-pressed="false"><span data-theme-label>Nền tối</span></button>
<span class="topbar-user" title="{{ auth()->user()->ho_ten }}">{{ auth()->user()->ho_ten }} · {{ auth()->user()->role }}</span>
</header>
<main class="main-wrap" id="mainWrap">
<div class="admin-mobile mb-3">
<a class="btn btn-sm btn-outline-primary" href="{{ route('home') }}" target="_blank" rel="noopener noreferrer">Xem website ↗</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('lichchay.index') }}">{{ auth()->user()->role === 'Staff' ? 'Lịch chạy và soát vé' : 'Lịch chạy' }}</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('tuyen.index') }}">Tuyến</a>@if(auth()->user()->role==='Admin') <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.dashboard') }}">Tổng quan</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.users') }}">Người dùng</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.news.index') }}">Tin tức</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.vnpay') }}">VNPAY</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.buses') }}">Xe</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.points') }}">Đón trả</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.contacts') }}">Liên hệ</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.reports') }}">Báo cáo</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.network') }}">Mạng lưới</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.nosql') }}">NoSQL</a> <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.activity') }}">Nhật ký</a>@endif <form class="d-inline-block" method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="admin-logout admin-logout-mobile">Đăng xuất</button></form></div>
@include('partials.messages') @yield('content')</main>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}">
</script>

</body>
</html>
