<div class="container page-head">
    <div class="page-banner">
        <nav class="crumbs" aria-label="مسیر صفحه">
            <span><a href="{{ $site->publicHomeUrl() }}">صفحه اصلی</a></span>
            @foreach ($crumbs ?? [] as $crumb)
                <span>
                    @if (! empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                        {{ $crumb['label'] }}
                    @endif
                </span>
            @endforeach
        </nav>
        <h1 class="page-title">{{ $title }}</h1>
        @if (! empty($lead))
            <p class="page-lead">{{ $lead }}</p>
        @endif
    </div>
</div>
