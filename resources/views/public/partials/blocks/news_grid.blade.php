@php
    $articles = $block['articles'] ?? collect();
    $feature = $articles->first();
    $rest = $articles->slice(1)->values();
    $categories = $block['categories'] ?? collect();
@endphp
<section class="section white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">{{ $block['title'] ?? 'آخرین اخبار' }}</h2>
                @if (! empty($block['subtitle']))
                    <p>{{ $block['subtitle'] }}</p>
                @endif
            </div>
            @if (! empty($block['more_url']))
                <a class="more" href="{{ $block['more_url'] }}">{{ $block['more_label'] ?: 'مشاهده آرشیو اخبار' }}<svg class="ic"><use href="#i-arrow"/></svg></a>
            @endif
        </div>
        @if (! empty($block['show_category_tabs']) && $categories->isNotEmpty())
            <div class="news-tabs">
                <a href="{{ route('public.news', $site) }}" @class(['active' => request()->routeIs('public.news')])>همه اخبار</a>
                @foreach ($categories as $category)
                    <a href="{{ route('public.category', [$site, $category->slug]) }}" @class(['active' => request()->routeIs('public.category') && request()->route('slug') === $category->slug])>{{ $category->name }}</a>
                @endforeach
            </div>
        @endif
        @if ($feature)
            <div class="news-feature-layout">
                <article class="news-feature">
                    <div class="news-feature-img" @if ($src = $feature->coverUrl()) style="background-image:url('{{ $src }}')" @endif>
                        @if ($feature->category)
                            <span class="tag">{{ $feature->category->name }}</span>
                        @endif
                    </div>
                    <div class="news-feature-content">
                        <h3><a href="{{ route('public.article', [$site, $feature->slug]) }}">{{ $feature->title }}</a></h3>
                        @if ($feature->summary)
                            <p>{{ \Illuminate\Support\Str::limit($feature->summary, 180) }}</p>
                        @endif
                        <div class="news-feature-bottom">
                            <span>@jalali($feature->published_at, 'Y/m/d')</span>
                            <a href="{{ route('public.article', [$site, $feature->slug]) }}">مشاهده جزئیات خبر<svg class="ic"><use href="#i-arrow"/></svg></a>
                        </div>
                    </div>
                </article>
                <aside class="news-side-list">
                    <span class="kicker">در یک نگاه</span>
                    <h3>خبرهای تازه</h3>
                    @forelse ($rest as $i => $article)
                        <div class="list-item">
                            <span class="num">{{ \App\Support\PersianDate::persianDigits((string) ($i + 1)) }}</span>
                            <a href="{{ route('public.article', [$site, $article->slug]) }}">
                                <h4>{{ $article->title }}</h4>
                                <p>{{ $article->category?->name }} • @jalali($article->published_at, 'Y/m/d')</p>
                            </a>
                        </div>
                    @empty
                        <p class="meta">خبر دیگری در این بخش نیست.</p>
                    @endforelse
                    @if (! empty($block['more_url']))
                        <a class="more" href="{{ $block['more_url'] }}">{{ $block['more_label'] ?: 'همه خبرها' }}<svg class="ic"><use href="#i-arrow"/></svg></a>
                    @endif
                </aside>
            </div>
        @else
            <p class="meta">هنوز خبری در این بخش نیست.</p>
        @endif
    </div>
</section>
