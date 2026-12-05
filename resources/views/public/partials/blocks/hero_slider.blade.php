@php
    $slides = $block['articles'] ?? collect();
    $side = $block['side'] ?? collect();
@endphp
@if ($slides->isNotEmpty() || $side->isNotEmpty())
<section class="hero" aria-label="اخبار برگزیده">
    <div class="container hero-grid">
        @if ($slides->isNotEmpty())
            <div class="hero-slider" id="heroSlider" aria-roledescription="carousel">
                @foreach ($slides as $i => $article)
                    <article class="hero-slide {{ $i === 0 ? 'active' : '' }}" @if ($src = $article->coverUrl()) style="background-image:url('{{ $src }}')" @endif>
                        <a class="hero-cap" href="{{ route('public.article', [$site, $article->slug]) }}">
                            @if ($article->category)
                                <span class="tag">{{ $article->category->name }}</span>
                            @endif
                            <h2>{{ $article->title }}</h2>
                            @if ($article->summary)
                                <p>{{ \Illuminate\Support\Str::limit($article->summary, 140) }}</p>
                            @endif
                            <div class="meta">@jalali($article->published_at, 'Y/m/d')</div>
                        </a>
                    </article>
                @endforeach
                @if ($slides->count() > 1)
                    <div class="slider-controls">
                        <button type="button" class="arrow" id="slidePrev" aria-label="اسلاید قبلی">›</button>
                        <div class="slider-dots" id="sliderDots">
                            @foreach ($slides as $i => $article)
                                <button type="button" class="{{ $i === 0 ? 'active' : '' }}" aria-label="اسلاید {{ $i + 1 }}"></button>
                            @endforeach
                        </div>
                        <button type="button" class="arrow" id="slideNext" aria-label="اسلاید بعدی">‹</button>
                    </div>
                @endif
            </div>
        @endif
        @if ($side->isNotEmpty())
            <div class="side-news">
                @foreach ($side as $article)
                    <a class="side-card" href="{{ route('public.article', [$site, $article->slug]) }}" @if ($src = $article->coverUrl()) style="background-image:url('{{ $src }}')" @endif>
                        <div>
                            <small>{{ $article->category?->name ?: 'خبر' }}</small>
                            <h3>{{ $article->title }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endif
