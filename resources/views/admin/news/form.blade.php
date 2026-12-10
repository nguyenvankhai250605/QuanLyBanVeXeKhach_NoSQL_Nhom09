@extends('layouts.admin')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4"><h1>{{ $item ? 'Chỉnh sửa bài viết' : 'Thêm bài viết' }}</h1><a class="btn btn-outline-secondary" href="{{ route('admin.news.index') }}">Quay lại danh sách</a></div>
<div class="card p-4" style="max-width:1000px"><form method="post" enctype="multipart/form-data" action="{{ $item ? route('admin.news.update',$item->id) : route('admin.news.store') }}">@csrf @if($item) @method('PUT') @endif
<label class="form-label" for="title">Tiêu đề <span class="text-danger">*</span></label><input class="form-control mb-3" id="title" name="title" maxlength="200" value="{{ old('title',$item?->title) }}" required>
<label class="form-label" for="subtitle">Mô tả ngắn</label><textarea class="form-control mb-3" id="subtitle" name="subtitle" maxlength="200" rows="2">{{ old('subtitle',$item?->subtitle) }}</textarea>
<label class="form-label" for="image">Ảnh minh họa</label><input class="form-control" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"><p class="small text-muted mt-2">JPG, PNG hoặc WebP, tối đa 3 MB. Để trống để giữ ảnh hiện tại.</p>
@if($item?->image_url)<img src="{{ asset($item->image_url) }}" alt="Ảnh hiện tại" class="rounded mb-2" style="width:240px;max-width:100%;height:140px;object-fit:cover"><div class="form-check mb-3"><input class="form-check-input" id="remove-image" name="remove_image" type="checkbox" value="1" @checked(old('remove_image'))><label class="form-check-label" for="remove-image">Xóa ảnh hiện tại</label></div>@endif
<label class="form-label" for="content">Nội dung <span class="text-danger">*</span></label><textarea class="form-control" id="content" name="content" rows="14" maxlength="100000" required>{{ old('content',$item?->content) }}</textarea><p class="small text-muted mt-2">Nhập văn bản, xuống dòng để chia đoạn. Bài viết hiển thị công khai ngay sau khi lưu.</p>
<div class="d-flex gap-2 mt-4"><button class="btn btn-primary">{{ $item ? 'Lưu thay đổi' : 'Đăng bài viết' }}</button><a class="btn btn-outline-secondary" href="{{ route('admin.news.index') }}">Hủy</a></div>
</form></div>
@endsection
