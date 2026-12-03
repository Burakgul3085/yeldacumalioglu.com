@props(['paginator'])
@if ($paginator->hasPages())
    <nav class="pager" aria-label="Sayfalama">
        @if ($paginator->onFirstPage())
            <span class="dis">←</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('site.prev') }}">←</a>
        @endif
        @foreach (range(1, $paginator->lastPage()) as $p)
            @if ($p == $paginator->currentPage())
                <span class="cur" aria-current="page">{{ $p }}</span>
            @elseif ($p === 1 || $p === $paginator->lastPage() || abs($p - $paginator->currentPage()) <= 2)
                <a href="{{ $paginator->url($p) }}">{{ $p }}</a>
            @elseif (abs($p - $paginator->currentPage()) === 3)
                <span class="dis">…</span>
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('site.next') }}">→</a>
        @else
            <span class="dis">→</span>
        @endif
    </nav>
@endif
