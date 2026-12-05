@php
    use App\Enums\ArticleFormat;
    use App\Support\VideoEmbed;
    $embed = VideoEmbed::resolve($article->video_embed_url);
@endphp

@extends('public.layout')

@section('title', $article->meta_title ?: $article->title)

@include('public.forms.assets')

@section('content')
    @include('public.partials.page-banner', [
        'site' => $site,
        'title' => 'جزئیات خبر',
        'crumbs' => [
            ['label' => 'آرشیو اخبار', 'url' => route('public.news', $site)],
            ['label' => $article->displayTitle()],
        ],
    ])
    <div class="container page-body">
        <div class="layout">
            <div>
                <article class="article">
                    @if ($article->featuredMedia?->publicUrl() && $article->format !== ArticleFormat::Video)
                        <div class="article-img" style="background-image:url('{{ $article->featuredMedia->publicUrl() }}')"></div>
                    @endif
                    <div class="article-body">
                        @if ($article->category)
                            <span class="tag">{{ $article->category->name }}</span>
                        @endif
                        <h2 class="a-title">{{ $article->displayTitle() }}</h2>
                        <div class="meta-row">
                            <span><svg class="ic"><use href="#i-cal"/></svg> @jalali($article->published_at, 'Y/m/d')</span>
                            <span><svg class="ic"><use href="#i-clock"/></svg> @jalali($article->published_at, 'H:i')</span>
                            @if ($article->author)
                                <span><svg class="ic"><use href="#i-user"/></svg> {{ $article->author->name }}</span>
                            @endif
                            @if ($article->photographer)
                                <span>عکاس: {{ $article->photographer }}</span>
                            @endif
                            <button class="btn" type="button" data-print><svg class="ic"><use href="#i-print"/></svg> چاپ خبر</button>
                        </div>

                        @if ($article->summary)
                            <p class="lead-p">{{ $article->summary }}</p>
                        @endif

                        @if ($article->format === ArticleFormat::Video || ($article->format === ArticleFormat::Mixed && ($article->videoMedia || $embed)))
                            <div class="article-video">
                                @if ($article->videoMedia?->publicUrl())
                                    <video controls preload="metadata" poster="{{ $article->featuredMedia?->publicUrl() }}">
                                        <source src="{{ $article->videoMedia->publicUrl() }}" type="{{ $article->videoMedia->mime_type }}">
                                    </video>
                                @elseif ($embed)
                                    <iframe src="{{ $embed['src'] }}" title="{{ $embed['title'] }}" allowfullscreen loading="lazy"></iframe>
                                @endif
                            </div>
                        @endif

                        @if ($article->body)
                            <div class="prose">{!! app(\App\Services\Forms\ExpandFormShortcodes::class)->inHtml($article->body, $site) !!}</div>
                        @endif

                        @include('public.articles.blocks', ['site' => $site, 'blocks' => $article->content_blocks ?? []])

                        @if ($article->attachments->isNotEmpty())
                            @if ($article->gallery_caption)
                                <p class="meta">{{ $article->gallery_caption }}</p>
                            @endif
                            <div class="photo-gallery">
                                @foreach ($article->attachments as $attachment)
                                    @if ($attachment->media?->publicUrl())
                                        <a href="{{ $attachment->media->publicUrl() }}" target="_blank" rel="noopener">
                                            <img src="{{ $attachment->media->publicUrl() }}" alt="" loading="lazy">
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        @if ($article->tags->isNotEmpty())
                            <div class="tags">
                                @foreach ($article->tags as $tag)
                                    <span>{{ $tag->name }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </article>
            </div>
            <aside class="aside">
                @if (($latestArticles ?? collect())->isNotEmpty())
                    <div class="box">
                        <h3>آخرین اخبار</h3>
                        @foreach ($latestArticles as $i => $item)
                            <div class="list-item">
                                <span class="num">{{ \App\Support\PersianDate::persianDigits((string) ($i + 1)) }}</span>
                                <a href="{{ route('public.article', [$site, $item->slug]) }}">
                                    <h4>{{ $item->title }}</h4>
                                    <p>{{ $item->category?->name }} • @jalali($item->published_at, 'Y/m/d')</p>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
                @if (($navCategories ?? collect())->isNotEmpty())
                    <div class="box">
                        <h3>دسته‌بندی اخبار</h3>
                        <div class="tags" style="margin:0">
                            @foreach ($navCategories as $category)
                                <a href="{{ route('public.category', [$site, $category->slug]) }}">{{ $category->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </aside>
        </div>
    </div>
@endsection
