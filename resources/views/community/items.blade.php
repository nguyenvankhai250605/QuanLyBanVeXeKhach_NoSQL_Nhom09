@if(!$community['available'])
<div class="alert alert-warning" role="status">Chưa tải được nội dung cộng đồng. Bạn vẫn có thể sử dụng các chức năng chính.</div>
@else
@forelse($community['items'] as $entry)
<div class="border rounded p-3 mb-3">
<div class="d-flex justify-content-between gap-2"><b>{{ $entry['displayName'] }}</b><small class="text-muted">{{ \Carbon\Carbon::parse($entry['createdAt'])->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small></div>
@if($kind === 'reviews')<div class="text-warning fw-bold">{{ $entry['rating'] }}/5 ★</div>@endif
<p class="mb-2" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $entry['content'] }}</p>
@auth
@if((int)$entry['userId'] === (int)auth()->id())
<details class="mb-2"><summary class="text-primary">Sửa nội dung của tôi</summary>
<form method="post" action="{{ route('community.update',[$kind,$entry['id']]) }}" class="mt-2">@csrf @method('PUT')
@if($kind === 'reviews')<label class="form-label">Số sao<select name="rating" class="form-select">@for($star=1;$star<=5;$star++)<option value="{{ $star }}" @selected($entry['rating']===$star)>{{ $star }} sao</option>@endfor</select></label>@endif
<label class="d-block">Nội dung<textarea name="content" class="form-control" rows="3" required maxlength="2000">{{ $entry['content'] }}</textarea></label>
<button class="btn btn-sm btn-primary mt-2">Lưu thay đổi</button></form></details>
@endif
@if((int)$entry['userId'] === (int)auth()->id() || auth()->user()->role==='Admin')
<form method="post" action="{{ route('community.destroy',[$kind,$entry['id']]) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Xóa nội dung</button></form>
@endif
@endauth
</div>
@empty<p class="text-muted">Chưa có nội dung phù hợp.</p>@endforelse
{{ $community['items']->links() }}
@endif
