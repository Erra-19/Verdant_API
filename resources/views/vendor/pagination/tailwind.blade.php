@if ($paginator->hasPages())
<nav class="flex items-center justify-between mt-2">
    <span class="text-xs text-muted">
        Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
    </span>
    <div class="flex gap-1">
        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span class="px-3 py-1 text-xs rounded border border-border text-muted cursor-not-allowed">‹</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="px-3 py-1 text-xs rounded border border-border text-muted hover:text-slate-200 hover:border-green/40 transition">‹</a>
        @endif

        {{-- Pages --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-3 py-1 text-xs text-muted">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="px-3 py-1 text-xs rounded bg-green/10 border border-green/40 text-green">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="px-3 py-1 text-xs rounded border border-border text-muted hover:text-slate-200 transition">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="px-3 py-1 text-xs rounded border border-border text-muted hover:text-slate-200 hover:border-green/40 transition">›</a>
        @else
            <span class="px-3 py-1 text-xs rounded border border-border text-muted cursor-not-allowed">›</span>
        @endif
    </div>
</nav>
@endif
