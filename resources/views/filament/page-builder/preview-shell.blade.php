@php
    $kind = $kind ?? 'rich_text';
    $heading = $heading ?? $title ?? $label ?? '';
    $sourceLabel = [
        'latest' => 'آخرین اخبار',
        'featured' => 'اخبار ویژه',
        'selected' => 'اخبار منتخب',
        'category' => 'یک دسته‌بندی',
        'photo' => 'اخبار تصویری',
        'video' => 'اخبار ویدیویی',
    ][$source ?? 'latest'] ?? 'آخرین اخبار';
@endphp
<div class="pluto-pb-preview pluto-pb-preview--{{ $kind }}">
    @switch($kind)
        @case('breaking')
            <div class="pluto-pb-preview__breaking">
                <span>{{ $heading !== '' ? $heading : 'خبر فوری' }}</span>
                <em>تیتر اخبار زنده از «{{ $sourceLabel }}» اینجا می‌دود</em>
            </div>
            @break

        @case('hero_slider')
            <div class="pluto-pb-preview__hero">
                <div class="pluto-pb-preview__hero-main">
                    <b>اسلایدر ویژه</b>
                    <small>{{ $sourceLabel }} · {{ $limit ?? 5 }} اسلاید</small>
                </div>
                <div class="pluto-pb-preview__hero-side">
                    <i></i><i></i>
                </div>
            </div>
            @break

        @case('news_grid')
            <div class="pluto-pb-preview__news">
                <div class="pluto-pb-preview__kicker">{{ $heading !== '' ? $heading : 'آخرین اخبار' }}</div>
                <div class="pluto-pb-preview__news-grid">
                    <div class="pluto-pb-preview__feature"></div>
                    <ul>
                        <li></li><li></li><li></li><li></li>
                    </ul>
                </div>
            </div>
            @break

        @case('notices')
            <div class="pluto-pb-preview__split">
                <div>
                    <div class="pluto-pb-preview__kicker">{{ $heading !== '' ? $heading : 'اطلاعیه‌ها' }}</div>
                    <div class="pluto-pb-preview__rows"><i></i><i></i><i></i></div>
                </div>
                <aside></aside>
            </div>
            @break

        @case('services')
            <div class="pluto-pb-preview__kicker">{{ $heading !== '' ? $heading : 'خدمات' }}</div>
            <div class="pluto-pb-preview__tiles">
                <i></i><i></i><i></i><i></i><i></i><i></i>
            </div>
            @break

        @case('media')
            <div class="pluto-pb-preview__media">
                <div class="pluto-pb-preview__media-feature"><span></span></div>
                <div class="pluto-pb-preview__rows"><i></i><i></i><i></i></div>
            </div>
            @break

        @case('links_grid')
            <div class="pluto-pb-preview__kicker">{{ $heading !== '' ? $heading : 'پیوندها' }}</div>
            <div class="pluto-pb-preview__pills"><i></i><i></i><i></i><i></i></div>
            @break

        @case('form')
            <div class="pluto-pb-preview__form">
                <b>فرم سایت</b>
                <i></i><i></i><i class="wide"></i>
            </div>
            @break

        @default
            <div class="pluto-pb-preview__text">
                <b>{{ $heading !== '' ? $heading : 'متن آزاد' }}</b>
                <i></i><i></i><i></i>
            </div>
    @endswitch
</div>
