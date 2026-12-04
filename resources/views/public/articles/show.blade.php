@extends('public.layout')

@php
    use App\Enums\ArticleFormat;
    use App\Support\VideoEmbed;
    $embed = VideoEmbed::resolve($article->video_embed_url);
@endphp

@section('title', $article->meta_title ?: $article->title)

@include('public.forms.assets')

@section('content')
    <article>
        <p class="meta">
            @jalali($article->published_at, 'Y/m/d H:i')
            @if ($article->category)
                · <a href="{{ route('public.category', [$site, $article->category->slug]) }}">{{ $article->category->name }}</a>
            @endif
            @if ($article->author)
                · {{ $article->author->name }}
            @endif
            @if ($article->photographer)
                · عکاس: {{ $article->photographer }}
            @endif
        </p>
        <h1 class="page-title">{{ $article->displayTitle() }}</h1>
        @if ($article->summary)
            <p style="color:var(--muted); font-size:1.1rem; margin-top:-.4rem;">{{ $article->summary }}</p>
        @endif

        @if ($article->format === ArticleFormat::Video || ($article->format === ArticleFormat::Mixed && ($article->videoMedia || $embed)))
            <div class="article-video" style="margin:1.2rem 0;">
                @if ($article->videoMedia?->publicUrl())
                    <video controls preload="metadata" poster="{{ $article->featuredMedia?->publicUrl() }}" style="width:100%; border-radius:.4rem;">
                        <source src="{{ $article->videoMedia->publicUrl() }}" type="{{ $article->videoMedia->mime_type }}">
                    </video>
                @elseif ($embed)
                    <iframe src="{{ $embed['src'] }}" title="{{ $embed['title'] }}" allowfullscreen loading="lazy" style="width:100%; aspect-ratio:16/9; border:0; border-radius:.4rem;"></iframe>
                @endif
            </div>
        @endif

        @if ($article->featuredMedia?->publicUrl() && $article->format !== ArticleFormat::Video)
            <p style="margin:1.2rem 0;">
                <img src="{{ $article->featuredMedia->publicUrl() }}" alt="{{ $article->featuredMedia->alt_text ?: $article->title }}" style="width:100%; border-radius:.4rem;">
            </p>
        @endif

        @if ($article->body)
            <div class="prose">{!! app(\App\Services\Forms\ExpandFormShortcodes::class)->inHtml($article->body, $site) !!}</div>
        @endif

        @include('public.articles.blocks', ['site' => $site, 'blocks' => $article->content_blocks ?? []])

        @if ($article->attachments->isNotEmpty())
            <section style="margin-top:2rem;">
                @if ($article->gallery_caption)
                    <p class="meta" style="margin-bottom:.8rem;">{{ $article->gallery_caption }}</p>
                @endif
                <div class="photo-gallery" style="display:grid; grid-template-columns:repeat(auto-fill,minmax(160px,1fr)); gap:.65rem;">
                    @foreach ($article->attachments as $attachment)
                        @if ($attachment->media?->publicUrl())
                            <a href="{{ $attachment->media->publicUrl() }}" target="_blank" rel="noopener">
                                <img src="{{ $attachment->media->publicUrl() }}" alt="" style="width:100%; height:140px; object-fit:cover; border-radius:.35rem;">
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection