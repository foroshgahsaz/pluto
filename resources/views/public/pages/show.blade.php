@extends('public.layout')

@section('title', $page->title.' — '.$branding['title'])

@include('public.forms.assets')

@section('content')
    @include('public.partials.page-banner', [
        'site' => $site,
        'title' => $page->title,
        'crumbs' => [['label' => $page->title]],
    ])
    @if (! empty($blocks))
        @include('public.partials.render-blocks', ['blocks' => $blocks, 'site' => $site])
    @endif
    @if (filled($page->body))
        <div class="container page-body">
            <div class="layout">
                <div class="article">
                    <div class="article-body">
                        <div class="prose">{!! app(\App\Services\Forms\ExpandFormShortcodes::class)->inHtml($page->body, $site) !!}</div>
                    </div>
                </div>
                @if (($latestArticles ?? collect())->isNotEmpty())
                    <aside class="aside">
                        <div class="box">
                            <h3>آخرین اخبار</h3>
                            @foreach ($latestArticles as $i => $article)
                                <div class="list-item">
                                    <span class="num">{{ \App\Support\PersianDate::persianDigits((string) ($i + 1)) }}</span>
                                    <a href="{{ route('public.article', [$site, $article->slug]) }}">
                                        <h4>{{ $article->title }}</h4>
                                        <p>@jalali($article->published_at, 'Y/m/d')</p>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </aside>
                @endif
            </div>
        </div>
    @endif
@endsection
