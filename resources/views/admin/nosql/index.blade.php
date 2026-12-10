@extends('layouts.admin')
@section('content')
<h2>Dữ liệu NoSQL</h2>
<div class="d-flex flex-wrap gap-2 my-3">@foreach($health as $name=>$state)<span class="badge {{ $state==='ok'?'text-bg-success':'text-bg-warning' }}">{{ $name }}: {{ $state==='ok'?'Sẵn sàng':'Chưa kết nối' }}</span>@endforeach</div>
<a class="btn btn-outline-primary mb-3" href="{{ route('admin.activity') }}">Tra cứu nhật ký hoạt động</a>
<form method="get" class="row g-2 mb-4">
<div class="col-md-3"><label>Loại nội dung<select class="form-select" name="kind"><option value="reviews" @selected($kind==='reviews')>Đánh giá chuyến</option><option value="news_comments" @selected($kind==='news_comments')>Bình luận tin tức</option></select></label></div>
<div class="col-md-3"><label>Từ khóa<input class="form-control" name="q" value="{{ request('q') }}" maxlength="100"></label></div>
<div class="col-md-2"><label>Mã chuyến / mã tin<input class="form-control" type="number" min="1" name="target" value="{{ request('target') }}"></label></div>
<div class="col-md-2"><label>Số sao<select class="form-select" name="rating"><option value="">Tất cả</option>@for($star=1;$star<=5;$star++)<option value="{{ $star }}" @selected(request('rating')==$star)>{{ $star }}</option>@endfor</select></label></div>
<div class="col-md-2 align-self-end"><button class="btn btn-primary">Tìm kiếm</button></div>
</form>
@include('community.items',['community'=>$data])
<h3 class="mt-4">Thống kê đánh giá</h3>
<form method="get" class="d-flex gap-2 mb-3"><input type="hidden" name="kind" value="{{ $kind }}"><select class="form-select w-auto" name="group"><option value="lichChayId">Theo chuyến</option><option value="tuyenId" @selected(request('group')==='tuyenId')>Theo tuyến</option></select><button class="btn btn-outline-primary">Thống kê</button></form>
<div class="table-responsive"><table class="table"><thead><tr><th>Chuyến / tuyến</th><th>Số đánh giá</th><th>Điểm trung bình</th></tr></thead><tbody>@forelse($stats as $row)<tr><td>#{{ $row['targetId'] }} · {{ $labels[$row['targetId']] ?? 'Dữ liệu tham chiếu đã thay đổi' }}</td><td>{{ $row['count'] }}</td><td>{{ $row['average'] }}/5</td></tr>@empty<tr><td colspan="3">Chưa có thống kê.</td></tr>@endforelse</tbody></table></div>
@endsection
