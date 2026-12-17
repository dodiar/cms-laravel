@if ($paginator->hasPages())
    <nav class="admin-pagination-nav" aria-label="Navigasi halaman">
        <div class="admin-pagination-summary">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} ({{ $paginator->total() }} total)
        </div>

        <ul class="admin-pagination-links">
            @if ($paginator->onFirstPage())
                <li><span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Sebelumnya</span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" class="btn btn-outline btn-sm" rel="prev">Sebelumnya</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="admin-pagination-ellipsis" aria-hidden="true">{{ $element }}</span></li>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <li><span class="btn btn-primary btn-sm" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}" class="btn btn-outline btn-sm">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" class="btn btn-outline btn-sm" rel="next">Berikutnya</a></li>
            @else
                <li><span class="btn btn-outline btn-sm is-disabled" aria-disabled="true">Berikutnya</span></li>
            @endif
        </ul>
    </nav>
@endif
