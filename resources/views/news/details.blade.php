@extends('layouts.app')
@section('content')
<article class="container-xl py-4">
<div class="row justify-content-center">
<div class="col-lg-9">
<div class="card-soft p-4">
<h1 class="section-title">{{ $item->title }}</h1>
<p class="text-muted">{{ $item->created_at->format('d/m/Y') }}</p>
<p class="lead">{{ $item->subtitle }}</p>
@if($item->image_url)<img class="img-fluid rounded mb-4 w-100" src="{{ asset($item->image_url) }}" alt="{{ $item->title }}">@endif
<div class="news-content">{{ $item->content }}</div>
<a class="btn btn-outline-secondary mt-4" href="{{ route('news.index') }}">Quay lại tin tức</a>
</div>
</div>
</div>
</article>
@include('community.comments')
@endsection
