@extends('layouts.admin')
@section('content')
<a class="ops-back" href="{{ route('admin.users', ['role'=>'Staff']) }}">← Danh sách nhân viên</a>
<div class="ops-page-heading"><div><span class="ops-eyebrow">QUẢN LÝ TÀI KHOẢN</span><h1>Thêm nhân viên</h1><p>Tạo tài khoản riêng cho từng người để theo dõi chính xác lịch sử soát vé.</p></div></div>
<div class="card p-4" style="max-width:860px">
<form method="post" action="{{ route('admin.users.staff.store') }}">@csrf
<div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="staff-name">Họ và tên <span aria-hidden="true">*</span></label><input class="form-control" id="staff-name" name="ho_ten" value="{{ old('ho_ten') }}" maxlength="100" autocomplete="name" required></div>
    <div class="col-md-6"><label class="form-label" for="staff-phone">Số điện thoại</label><input class="form-control" id="staff-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="20" autocomplete="tel"></div>
    <div class="col-12"><label class="form-label" for="staff-email">Email đăng nhập <span aria-hidden="true">*</span></label><input class="form-control" type="email" id="staff-email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="off" required><p class="ops-hint mb-0">Mỗi tài khoản cần email riêng. Hệ thống không gửi email kích hoạt.</p></div>
    <div class="col-md-6"><label class="form-label" for="staff-password">Mật khẩu ban đầu <span aria-hidden="true">*</span></label><input class="form-control" id="staff-password" type="password" name="password" minlength="8" maxlength="100" autocomplete="new-password" required></div>
    <div class="col-md-6"><label class="form-label" for="staff-confirm">Nhập lại mật khẩu <span aria-hidden="true">*</span></label><input class="form-control" id="staff-confirm" type="password" name="password_confirmation" minlength="8" maxlength="100" autocomplete="new-password" required></div>
</div>
<p class="ops-view-notice mt-4">Tài khoản được tạo với quyền <strong>Nhân viên</strong>, trạng thái <strong>Hoạt động</strong>. Nhân viên chỉ tra cứu tuyến/chuyến, xem hành khách và soát vé; không được thêm, sửa hoặc xóa tuyến/lịch chạy.</p>
<p class="ops-hint">Bàn giao email và mật khẩu trực tiếp cho nhân viên. Sau khi đăng nhập, nhân viên vào Chỉnh sửa thông tin để cấp và lưu mã khôi phục cá nhân. Mật khẩu không được hiển thị lại trong danh sách tài khoản.</p>
<div class="d-flex gap-2 flex-wrap"><button type="submit" class="btn btn-primary">Tạo tài khoản nhân viên</button><a class="btn btn-outline-secondary" href="{{ route('admin.users',['role'=>'Staff']) }}">Hủy</a></div>
</form>
</div>
@endsection
