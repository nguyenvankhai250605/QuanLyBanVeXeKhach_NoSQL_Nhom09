@if(session('success') || session('error') || session('notice'))
<div class="flash-stack" aria-label="Thông báo hệ thống">
    @foreach(['success'=>'Thành công', 'error'=>'Thông báo','notice'=>'Kết quả xử lý'] as $kind=>$title)
        @if(session($kind))
            <div class="flash-notice flash-{{ $kind==='notice'?'info':$kind }}" role="{{ $kind === 'error' ? 'alert' : 'status' }}" data-flash-notice>
                <span class="flash-symbol" aria-hidden="true">{{ $kind === 'success' ? '✓' : '!' }}</span>
                <div class="flash-content"><strong>{{ $title }}</strong><p>{{ session($kind) }}</p></div>
                <button class="flash-close" type="button" data-flash-close aria-label="Đóng thông báo">×</button>
                <span class="flash-lifetime" aria-hidden="true"></span>
            </div>
        @endif
    @endforeach
</div>
@endif
@if($errors->any())
<div class="container-xl form-error-summary" role="alert">
    <div class="alert alert-danger mb-0">
        <strong>Vui lòng kiểm tra lại thông tin</strong>
        <ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
</div>
@endif
