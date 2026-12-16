@php
    $homeUrl = $site->publicHomeUrl();
    $brandTitle = $branding['title'] ?? $site->name;
    $currentUrl = rtrim(url()->current(), '/');
    $isCurrent = fn (?string $url): bool => $url && rtrim($url, '/') === $currentUrl;
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $branding['meta_title'] ?? $site->name)</title>
    @if (! empty($branding['meta_description']))
        <meta name="description" content="{{ $branding['meta_description'] }}">
    @endif
    <link rel="alternate" type="application/rss+xml" title="{{ $brandTitle.' RSS' }}" href="{{ route('public.rss', $site) }}">
    <link rel="preload" href="{{ asset('fonts/AbarMidFaNum-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/public-portal.css') }}?v={{ @filemtime(public_path('css/public-portal.css')) ?: 1 }}">
    <style>
        :root {
            --tq: {{ $branding['primary'] ?? '#0b8478' }};
            --saf: {{ $branding['accent'] ?? '#f2b134' }};
        }
    </style>
    @stack('head')
</head>
<body>
@include('public.partials.icons')
<a class="skip" href="#main">پرش به محتوای اصلی</a>

<div class="topbar">
    <div class="container">
        <span>{{ $brandTitle }}</span>
        <div class="toplinks">
            <span>{{ \App\Support\PersianDate::format(now(), 'l، j F Y') }}</span>
            <a href="{{ route('public.rss', $site) }}">RSS</a>
            <a href="{{ route('public.photo_news', $site) }}">تصویری</a>
            <a href="{{ route('public.video_news', $site) }}">ویدئویی</a>
        </div>
    </div>
</div>

<header class="masthead">
    <div class="container brandrow">
        <a class="brand" href="{{ $homeUrl }}">
            <div class="seal" role="img" aria-label="{{ $brandTitle }}">
                <svg class="ic"><use href="#i-gov"/></svg>
            </div>
            <div>
                <h1>{{ $brandTitle }}</h1>
                <p>{{ $branding['tagline'] !== '' ? $branding['tagline'] : 'درگاه اطلاع‌رسانی' }}</p>
            </div>
        </a>
        <div class="brand-actions">
            <a class="btn" href="{{ route('public.news', $site) }}">آرشیو اخبار</a>
            <a class="btn solid" href="{{ route('public.photo_news', $site) }}">اخبار تصویری</a>
        </div>
    </div>
</header>

<nav class="nav" aria-label="منوی اصلی">
    <div class="nav-inner">
        <button class="mobile-toggle" id="toggle" type="button" aria-label="باز کردن منو" aria-expanded="false" aria-controls="navlinks">
            <svg class="ic"><use href="#i-menu"/></svg>فهرست
        </button>
        <div class="navlinks" id="navlinks">
            <a href="{{ $homeUrl }}" @class(['active' => $isCurrent($homeUrl)])>صفحه اصلی</a>
            @forelse ($menu ?? [] as $item)
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" @class(['active' => $isCurrent($item['url'])])>{{ $item['title'] }}</a>
                @endif
            @empty
                <a href="{{ route('public.news', $site) }}" @class(['active' => request()->routeIs('public.news', 'public.article')])>آرشیو اخبار</a>
            @endforelse
        </div>
        <form class="search" action="{{ route('public.search', $site) }}" method="get" role="search">
            <input type="search" name="q" value="{{ request('q') }}" aria-label="جست‌وجو" placeholder="جست‌وجو در سایت...">
            <button type="submit" aria-label="جست‌وجو"><svg class="ic"><use href="#i-find"/></svg></button>
        </form>
    </div>
</nav>

<main id="main">
    @yield('content')
</main>

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h3>{{ $brandTitle }}</h3>
                <p>{{ $branding['tagline'] !== '' ? $branding['tagline'] : 'درگاه اطلاع‌رسانی و خدمات الکترونیکی.' }}</p>
            </div>
            <div>
                <h3>دسترسی سریع</h3>
                <a href="{{ $homeUrl }}">صفحه اصلی</a>
                <a href="{{ route('public.news', $site) }}">آرشیو اخبار</a>
                <a href="{{ route('public.search', $site) }}">جستجو</a>
            </div>
            <div>
                <h3>رسانه</h3>
                <a href="{{ route('public.photo_news', $site) }}">اخبار تصویری</a>
                <a href="{{ route('public.video_news', $site) }}">اخبار ویدئویی</a>
                <a href="{{ route('public.rss', $site) }}">خبرخوان RSS</a>
            </div>
            <div>
                <h3>فهرست</h3>
                @foreach ($menu ?? [] as $item)
                    @if ($item['url'])
                        <a href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                    @endif
                @endforeach
            </div>
        </div>
        <div class="footer-bottom">
            <span>© @jalali(now(), 'Y') {{ $brandTitle }}</span>
            <span>سامانه خبری پلوتون</span>
        </div>
    </div>
</footer>
<script defer src="{{ asset('js/public-portal.js') }}?v={{ @filemtime(public_path('js/public-portal.js')) ?: 1 }}"></script>
</body>
</html>
