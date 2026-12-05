@if ($paginator->hasPages())
    <nav class="pluto-pager" role="navigation" aria-label="صفحه‌بندی">
        @if (method_exists($paginator, 'total'))
            <p class="pluto-pager__meta">
                نمایش
                <strong>{{ \App\Support\PersianDate::persianDigits((string) $paginator->firstItem()) }}</strong>
                تا
                <strong>{{ \App\Support\PersianDate::persianDigits((string) $paginator->lastItem()) }}</strong>
                از
                <strong>{{ \App\Support\PersianDate::persianDigits((string) $paginator->total()) }}</strong>
            </p>
        @endif

        <div class="pluto-pager__buttons">
            @if ($paginator->onFirstPage())
                <span class="pluto-pager__btn is-disabled">قبلی</span>
            @else
                <button
                    type="button"
                    class="pluto-pager__btn"
                    wire:click="previousPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled"
                >قبلی</button>
            @endif

            @if (method_exists($paginator, 'lastPage'))
                @php
                    $current = $paginator->currentPage();
                    $last = $paginator->lastPage();
                    $from = max(1, $current - 2);
                    $to = min($last, $current + 2);
                @endphp
                @for ($page = $from; $page <= $to; $page++)
                    @if ($page === $current)
                        <span class="pluto-pager__btn is-current">{{ \App\Support\PersianDate::persianDigits((string) $page) }}</span>
                    @else
                        <button
                            type="button"
                            class="pluto-pager__btn"
                            wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                            wire:loading.attr="disabled"
                        >{{ \App\Support\PersianDate::persianDigits((string) $page) }}</button>
                    @endif
                @endfor
            @endif

            @if ($paginator->hasMorePages())
                <button
                    type="button"
                    class="pluto-pager__btn"
                    wire:click="nextPage('{{ $paginator->getPageName() }}')"
                    wire:loading.attr="disabled"
                >بعدی</button>
            @else
                <span class="pluto-pager__btn is-disabled">بعدی</span>
            @endif
        </div>
    </nav>
@endif
