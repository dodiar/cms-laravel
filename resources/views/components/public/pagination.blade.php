@props([
    'paginator',
])

@if ($paginator->hasPages())
    <nav class="pagination-nav" aria-label="Navigasi halaman">
        <ul class="pagination-list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="pagination-link is-disabled" aria-disabled="true">Sebelumnya</span>
                @else
                    <a class="pagination-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                        Sebelumnya
                    </a>
                @endif
            </li>

            @foreach ($paginator->getUrlRange(1, $paginator->lastPage()) as $page => $url)
                <li>
                    @if ($page === $paginator->currentPage())
                        <span class="pagination-link is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="pagination-link" href="{{ $url }}">{{ $page }}</a>
                    @endif
                </li>
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a class="pagination-link" href="{{ $paginator->nextPageUrl() }}" rel="next">
                        Berikutnya
                    </a>
                @else
                    <span class="pagination-link is-disabled" aria-disabled="true">Berikutnya</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
