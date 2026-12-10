@extends('layouts.app')
@section('content')
<section class="container-xl py-4">
<h2 class="section-title mb-4">Tin tức du lịch</h2>
<div class="row g-4">@forelse($items as $n)<div class="col-md-4">
<div class="card-soft news-card h-100">
@if($n->image_url)<img src="{{ asset($n->image_url) }}" alt="{{ $n->title }}" loading="lazy">@endif
<div class="p-4">
<h5>{{ $n->title }}</h5>
<p>{{ $n->subtitle }}</p>
<a href="{{ route('news.show',$n->id) }}" class="btn btn-outline-primary">Đọc thêm</a>
</div>
</div>
</div>@empty<p>Chưa có bài viết.</p>@endforelse</div>
<div class="mt-4">{{ $items->onEachSide(1)->links() }}</div>
</section>
@endsection
