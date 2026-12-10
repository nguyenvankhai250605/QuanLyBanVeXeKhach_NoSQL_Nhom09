<section class="container-xl mt-4"><div class="row justify-content-center"><div class="col-lg-9"><div class="card-soft p-4">
<h3 class="section-title">Bình luận</h3>
@auth
@if($community['available'])<form method="post" action="{{ route('comments.store',$item->id) }}" class="mb-4">@csrf<label class="d-block">Nội dung bình luận<textarea class="form-control" name="content" rows="3" required maxlength="2000">{{ old('content') }}</textarea></label><button class="btn btn-brand mt-2">Gửi bình luận</button></form>@endif
@else<p><a href="{{ route('login') }}">Đăng nhập</a> để bình luận.</p>@endauth
@include('community.items',['kind'=>'news_comments'])
</div></div></div></section>
