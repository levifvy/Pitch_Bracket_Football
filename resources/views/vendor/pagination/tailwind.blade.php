@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 text-sm text-gray-600" aria-label="{{ __('Pages') }}">
        <p>{{ __(':from to :to of :total', ['from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}</p>
        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary opacity-50" aria-disabled="true">{{ __('Previous') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-secondary" rel="prev">{{ __('Previous') }}</a>
            @endif
            <span class="px-2 tabular-nums">{{ __('Page :page of :total', ['page' => $paginator->currentPage(), 'total' => $paginator->lastPage()]) }}</span>
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-secondary" rel="next">{{ __('Next') }}</a>
            @else
                <span class="btn btn-secondary opacity-50" aria-disabled="true">{{ __('Next') }}</span>
            @endif
        </div>
    </nav>
@endif
