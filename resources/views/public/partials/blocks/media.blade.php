@php
    $feature = $block['feature'] ?? null;
    $photos = $block['photos'] ?? collect();
    $videos = $block['videos'] ?? collect();
@endphp
@if ($feature || $photos->isNotEmpty() || $videos->isNotEmpty())
<section class="section white">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 class="section-title">{{ $block['title'] ?? 'رسانه و چندرسانه‌ای' }}</h2>
                @if (! empty($block['subtitle']))
                    <p>{{ $block['subtitle'] }}</p>
                @endif
            </div>
            @if (! empty($block['more_url']))
                <a class="more" href="{{ $block['more_url'] }}">{{ $block['more_label'] ?: 'مشاهده همه رسانه‌ها' }}<svg class="ic"><use href="#i-arrow"/></svg></a>
            @endif
        </div>
        <div class="media-grid">
            @if ($feature)
                <a class="media-feature" href="{{ route('public.article', [$site, $feature->slug]) }}" aria-label="{{ $feature->title }}">
                    <div class="media-feature-image" @if ($src = $feature->coverUrl()) style="--media-cover:url('{{ $src }}')" @endif></div>
                    <span class="tag media-chip">{{ $feature->category?->name ?: 'رسانه' }}</span>
                    <span class="media-play" aria-hidden="true"><svg class="ic"><use href="#i-play"/></svg></span>
                    <div class="media-feature-copy">
                        <span class="media-meta">@jalali($feature->published_at, 'Y/m/d')</span>
                        <h3>{{ $feature->title }}</h3>
                        @if ($feature->summary)
                            <p>{{ \Illuminate\Support\Str::limit($feature->summary, 140) }}</p>
                        @endif
                    </div>
                </a>
            @endif
            <div class="media-categories">
                <a class="media-category" href="{{ $block['photo_url'] ?? route('public.photo_news', $site) }}">
                    <span class="media-icon"><svg class="ic"><use href="#i-photo"/></svg></span>
                    <span class="media-copy"><b>گالری تصاویر</b><small>تصاویر بازدیدها و رویدادها</small><em>مشاهده گالری</em></span>
                </a>
                <a class="media-category" href="{{ $block['video_url'] ?? route('public.video_news', $site) }}">
                    <span class="media-icon"><svg class="ic"><use href="#i-video"/></svg></span>
                    <span class="media-copy"><b>فیلم و ویدئو</b><small>گزارش‌ها و نشست‌های خبری</small><em>تماشای ویدئو</em></span>
                </a>
                <a class="media-category" href="{{ route('public.news', $site) }}">
                    <span class="media-icon"><svg class="ic"><use href="#i-report"/></svg></span>
                    <span class="media-copy"><b>گزارش‌های خبری</b><small>روایت تصویری و مکتوب</small><em>مطالعه گزارش‌ها</em></span>
                </a>
            </div>
        </div>
    </div>
</section>
@endif
