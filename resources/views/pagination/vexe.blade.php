@if ($paginator->hasPages())
<nav class="vexe-pagination" role="navigation" aria-label="Điều hướng phân trang">
    <p class="pager-summary">
        Hiển thị <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
        trên <strong>{{ $paginator->total() }}</strong> kết quả
    </p>
    <div class="pager-controls">
        @if ($paginator->onFirstPage())
            <span class="pager-link is-disabled" aria-disabled="true">Trước</span>
        @else
            <a class="pager-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước">Trước</a>
        @endif
        <ul class="pager-pages">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="pager-ellipsis" aria-hidden="true">{{ $element }}</span></li>
                @else
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span class="pager-link is-current" aria-current="page" aria-label="Trang {{ $page }}">{{ $page }}</span>
                            @else
                                <a class="pager-link" href="{{ $url }}" aria-label="Đi đến trang {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        <span class="pager-mobile-position">Trang {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a class="pager-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang tiếp">Tiếp</a>
        @else
            <span class="pager-link is-disabled" aria-disabled="true">Tiếp</span>
        @endif
    </div>
</nav>
@endif
