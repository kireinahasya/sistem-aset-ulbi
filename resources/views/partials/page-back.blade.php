@php($back = app(\App\Services\PageNavigation::class)->backLink(request(), $fallback, $sources ?? []))
<a class="btn btn-outline-primary d-inline-flex align-items-center gap-2 mb-3 directory-back-link" data-page-back href="{{ $back['url'] }}">
    <span class="directory-back-icon" aria-hidden="true">{{ $backSymbol ?? '←' }}</span>
    <span>{{ $backLabel ?? $back['label'] }}</span>
</a>
