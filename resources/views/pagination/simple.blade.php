@if ($paginator->hasPages())
<nav class="vexe-pagination" role="navigation" aria-label="Điều hướng phân trang">
    <p class="pager-summary">Trang {{ $paginator->currentPage() }}</p>
    <div class="pager-controls">
        @if ($paginator->onFirstPage())
            <span class="pager-link is-disabled" aria-disabled="true">Trước</span>
        @else
            <a class="pager-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Trước</a>
        @endif
        @if ($paginator->hasMorePages())
            <a class="pager-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Tiếp</a>
        @else
            <span class="pager-link is-disabled" aria-disabled="true">Tiếp</span>
        @endif
    </div>
</nav>
@endif
