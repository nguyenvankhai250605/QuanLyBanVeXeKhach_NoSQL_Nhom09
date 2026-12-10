@extends('layouts.admin')
@section('content')
<div class="d-flex justify-content-between flex-wrap gap-3 mb-4"><div><h1 class="h3">Mạng lưới tuyến</h1><p class="text-muted mb-0">Đồ thị các tuyến đang hoạt động, đồng bộ từ danh mục tuyến xe.</p></div><form method="post" action="{{ route('admin.network.sync') }}">@csrf<button class="btn btn-primary">Đồng bộ mạng lưới</button></form></div>
@if(!$available)<div class="alert alert-warning">Chưa kết nối được ArangoDB. Kiểm tra dịch vụ rồi đồng bộ lại.</div>
@else
<div class="row g-3 mb-4">@foreach(['places'=>'Địa điểm','routes'=>'Tuyến hoạt động','connections'=>'Kết nối'] as $key=>$label)<div class="col-md-4"><div class="card p-3"><span class="text-muted">{{ $label }}</span><strong class="fs-3">{{ $stats[$key]??0 }}</strong></div></div>@endforeach</div>
<div class="card p-3 mb-4"><h2 class="h5">Sơ đồ kết nối</h2><p class="small text-muted">Mũi tên chỉ chiều tuyến. Sơ đồ hiển thị tối đa 40 địa điểm và 100 kết nối. Mở ArangoDB Graph Viewer để xem toàn bộ.</p><div class="overflow-auto"><svg id="network-svg" viewBox="0 0 960 620" role="img" aria-label="Đồ thị mạng lưới tuyến xe" style="min-width:640px;width:100%;max-height:620px"></svg></div></div>
<div class="card p-3"><h2 class="h5">Các kết nối đang hiển thị</h2><div class="table-responsive"><table class="table"><thead><tr><th>Tuyến</th><th>Điểm đi</th><th>Điểm đến</th><th>Khoảng cách</th></tr></thead><tbody>
@php($labels=collect($graph['places'])->keyBy('_id'))
@forelse($graph['connections'] as $edge)<tr><td>#{{ $edge['routeId'] }}</td><td>{{ $labels[$edge['_from']]['name']??'' }}</td><td>{{ $labels[$edge['_to']]['name']??'' }}</td><td>{{ $edge['distanceKm']??'—' }} km</td></tr>@empty<tr><td colspan="4">Chưa có tuyến hoạt động.</td></tr>@endforelse
</tbody></table></div></div>
<script id="network-data" type="application/json">@json($graph)</script>
<script src="{{ asset('js/network-graph.js') }}" defer></script>
@endif
<a class="btn btn-outline-primary mt-3" href="{{ route('journeys.index') }}">Mở trang gợi ý hành trình</a>
@endsection
