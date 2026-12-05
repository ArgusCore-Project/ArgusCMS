@if ($paginator->hasPages())
    <nav class="ag-pages" aria-label="{{ __('Pages') }}">
        @if ($paginator->onFirstPage())
            <span class="ag-btn ag-btn--quiet" aria-disabled="true">{{ __('Newer') }}</span>
        @else
            <a class="ag-btn ag-btn--quiet" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Newer') }}</a>
        @endif
        <span class="ag-pages__at">{{ __('Page :n of :total', ['n' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}</span>
        @if ($paginator->hasMorePages())
            <a class="ag-btn ag-btn--quiet" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Older') }}</a>
        @else
            <span class="ag-btn ag-btn--quiet" aria-disabled="true">{{ __('Older') }}</span>
        @endif
    </nav>
@endif
