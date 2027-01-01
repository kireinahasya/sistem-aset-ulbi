@if ($paginator->hasPages())
    <nav class="directory-pagination" aria-label="Halaman katalog sarana">
        @if ($paginator->onFirstPage())
            <span class="directory-page-nav directory-page-prev directory-page-disabled" aria-disabled="true">
                <span aria-hidden="true">←</span><span class="directory-page-nav-label">Sebelumnya</span>
            </span>
        @else
            <a class="directory-page-nav directory-page-prev" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">
                <span aria-hidden="true">←</span><span class="directory-page-nav-label">Sebelumnya</span>
            </a>
        @endif
        <span class="directory-page-summary">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        <ol class="directory-page-list list-unstyled">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="directory-page-gap" aria-hidden="true">{{ $element }}</span></li>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page === $paginator->currentPage())
                                <span class="directory-page-number is-current" aria-current="page">{{ $page }}</span>
                            @else
                                <a class="directory-page-number" href="{{ $url }}" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ol>
        @if ($paginator->hasMorePages())
            <a class="directory-page-nav directory-page-next" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">
                <span class="directory-page-nav-label">Berikutnya</span><span aria-hidden="true">→</span>
            </a>
        @else
            <span class="directory-page-nav directory-page-next directory-page-disabled" aria-disabled="true">
                <span class="directory-page-nav-label">Berikutnya</span><span aria-hidden="true">→</span>
            </span>
        @endif
    </nav>
@endif
