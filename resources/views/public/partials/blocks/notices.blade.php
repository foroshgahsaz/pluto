@php
    $articles = $block['articles'] ?? collect();
    $ctaLinks = $block['cta_links'] ?? [];
    $hasCta = filled($block['cta_title'] ?? null) || filled($block['cta_body'] ?? null) || $ctaLinks !== [];
@endphp
@if ($articles->isNotEmpty() || $hasCta)
<section class="section">
    <div class="container split">
        <div class="panel">
            <div class="section-head">
                <h2 class="section-title">{{ $block['title'] ?? 'اطلاعیه‌ها' }}</h2>
                @if (! empty($block['more_url']))
                    <a class="more" href="{{ $block['more_url'] }}">{{ $block['more_label'] ?: 'همه اطلاعیه‌ها' }}<svg class="ic"><use href="#i-arrow"/></svg></a>
                @endif
            </div>
            @forelse ($articles as $article)
                <div class="list-item">
                    <div class="datebox"><b>@jalali($article->published_at, 'j')</b>@jalali($article->published_at, 'F')</div>
                    <a href="{{ route('public.article', [$site, $article->slug]) }}">
                        <h4>{{ $article->title }}</h4>
                        <p>{{ \Illuminate\Support\Str::limit($article->summary ?: '', 90) }}</p>
                    </a>
                </div>
            @empty
                <p class="meta">اطلاعیه‌ای ثبت نشده است.</p>
            @endforelse
        </div>
        @if ($hasCta)
            <aside class="governor-panel">
                @if (! empty($block['cta_title']))
                    <span class="gov-label">درگاه ارتباط مردمی</span>
                    <h3>{{ $block['cta_title'] }}</h3>
                @endif
                @if (! empty($block['cta_body']))
                    <p>{{ $block['cta_body'] }}</p>
                @endif
                @if ($ctaLinks !== [])
                    <div class="gov-links">
                        @foreach ($ctaLinks as $link)
                            @if (! empty($link['url']))
                                <a href="{{ $link['url'] }}">{{ $link['title'] }}</a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </aside>
        @endif
    </div>
</section>
@endif
