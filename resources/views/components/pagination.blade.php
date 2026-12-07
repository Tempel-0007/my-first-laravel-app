@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp

    <div class="flex flex-col gap-3 border-t border-line px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs text-muted">
            Showing
            <span class="font-medium text-ink">{{ $paginator->firstItem() }}</span>
            to
            <span class="font-medium text-ink">{{ $paginator->lastItem() }}</span>
            of
            <span class="font-medium text-ink">{{ $paginator->total() }}</span>
            results
        </p>

        <nav class="flex items-center gap-1" aria-label="Pagination">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm pointer-events-none opacity-50">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" /> Previous
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-secondary btn-sm" rel="prev">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" /> Previous
                </a>
            @endif

            <div class="hidden items-center gap-1 sm:flex">
                @if ($start > 1)
                    <a href="{{ $paginator->url(1) }}" class="btn btn-ghost btn-sm h-7 w-7 p-0">1</a>
                    @if ($start > 2)
                        <span class="px-1 text-xs text-faint">…</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page === $current)
                        <span class="btn btn-primary btn-sm h-7 w-7 p-0">{{ $page }}</span>
                    @else
                        <a href="{{ $paginator->url($page) }}" class="btn btn-ghost btn-sm h-7 w-7 p-0">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $last)
                    @if ($end < $last - 1)
                        <span class="px-1 text-xs text-faint">…</span>
                    @endif
                    <a href="{{ $paginator->url($last) }}" class="btn btn-ghost btn-sm h-7 w-7 p-0">{{ $last }}</a>
                @endif
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-secondary btn-sm" rel="next">
                    Next <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            @else
                <span class="btn btn-secondary btn-sm pointer-events-none opacity-50">
                    Next <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </span>
            @endif
        </nav>
    </div>
@endif
