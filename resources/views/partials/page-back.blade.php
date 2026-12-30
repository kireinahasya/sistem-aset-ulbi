@php($back = app(\App\Services\PageNavigation::class)->backLink(request(), $fallback, $sources ?? []))
<a class="btn btn-outline-primary d-inline-flex align-items-center gap-2 mb-3" data-page-back href="{{ $back['url'] }}">
    <span aria-hidden="true">←</span>
    <span>{{ $back['label'] }}</span>
</a>
