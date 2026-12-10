<section class="container-xl mt-4" id="trip-reviews"><div class="card-soft p-4">
<h3 class="section-title">Đánh giá chuyến đi</h3>
@if($community['available'])<p><b>{{ number_format($reviewStats['average'],1) }}/5 ★</b> · {{ $reviewStats['count'] }} đánh giá</p>@endif
<form method="get" class="d-flex gap-2 mb-3"><label>Lọc số sao<select name="rating" class="form-select"><option value="">Tất cả</option>@for($star=1;$star<=5;$star++)<option value="{{ $star }}" @selected(request('rating')==$star)>{{ $star }} sao</option>@endfor</select></label><button class="btn btn-outline-primary align-self-end">Lọc</button></form>
@auth
@if($community['available'] && $canReview && !$ownReview)
<form method="post" action="{{ route('reviews.store',$trip->id) }}" class="border rounded p-3 mb-4">@csrf
<h5>Chia sẻ trải nghiệm của bạn</h5>
<label>Số sao<select class="form-select" name="rating">@for($star=5;$star>=1;$star--)<option value="{{ $star }}" @selected(old('rating',5)==$star)>{{ $star }} sao</option>@endfor</select></label>
<label class="d-block mt-2">Nội dung<textarea class="form-control" rows="3" name="content" required maxlength="2000">{{ old('content') }}</textarea></label>
<button class="btn btn-brand mt-3">Gửi đánh giá</button></form>
@elseif($ownReview)<p class="text-muted">Bạn đã đánh giá chuyến này. Có thể sửa hoặc xóa đánh giá của mình bên dưới.</p>
@else<p class="text-muted">Bạn có thể đánh giá khi có vé đã thanh toán và chuyến đã khởi hành.</p>@endif
@else<p><a href="{{ route('login') }}">Đăng nhập</a> để đánh giá chuyến đã đi.</p>@endauth
@include('community.items',['kind'=>'reviews'])
@if($ownReview && !collect($community['items']->items())->contains(fn($x)=>$x['id']===$ownReview['id']))
<h5 class="mt-3">Đánh giá của tôi</h5>
@include('community.items',['kind'=>'reviews','community'=>['available'=>true,'items'=>new \Illuminate\Pagination\LengthAwarePaginator([$ownReview],1,10)]])
@endif
</div></section>
