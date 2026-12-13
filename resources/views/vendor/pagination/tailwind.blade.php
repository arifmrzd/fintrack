@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center justify-between gap-3 sm:flex-row">
        <p class="text-sm text-ink-muted">
            Showing <span class="num font-medium text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            of <span class="num font-medium text-ink">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-ghost cursor-not-allowed opacity-40" aria-disabled="true"><x-lucide-chevron-left class="h-4 w-4" /><span class="sr-only">Previous</span></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-ghost"><x-lucide-chevron-left class="h-4 w-4" /><span class="sr-only">Previous</span></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-sm text-ink-muted">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="num grid h-9 min-w-9 place-items-center rounded-lg bg-brand px-2 text-sm font-semibold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="num hidden h-9 min-w-9 place-items-center rounded-lg px-2 text-sm font-medium text-ink-muted hover:bg-canvas hover:text-ink sm:grid" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-ghost"><x-lucide-chevron-right class="h-4 w-4" /><span class="sr-only">Next</span></a>
            @else
                <span class="btn-ghost cursor-not-allowed opacity-40" aria-disabled="true"><x-lucide-chevron-right class="h-4 w-4" /><span class="sr-only">Next</span></span>
            @endif
        </div>
    </nav>
@endif
