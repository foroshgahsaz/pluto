@if ($paginator->hasPages())
    <nav class="pager" aria-label="صفحه‌بندی">
        @if (! $paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">قبلی</a>
        @endif
        @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
            @if ($page === $paginator->currentPage())
                <span class="on" aria-current="page">{{ \App\Support\PersianDate::persianDigits((string) $page) }}</span>
            @else
                <a href="{{ $url }}">{{ \App\Support\PersianDate::persianDigits((string) $page) }}</a>
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">بعدی</a>
        @endif
    </nav>
@endif
