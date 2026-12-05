@extends('public.layout')

@section('title', ($pageTitle ?? 'آرشیو اخبار').' — '.$branding['title'])

@section('content')
    @include('public.partials.page-banner', [
        'site' => $site,
        'title' => $pageTitle ?? 'آرشیو اخبار',
        'crumbs' => [['label' => $pageTitle ?? 'آرشیو اخبار']],
    ])
    <div class="container page-body">
        <div class="cards">
            @forelse ($articles as $article)
                <a class="ncard" href="{{ route('public.article', [$site, $article->slug]) }}">
                    <div class="ncard-img" @if ($src = $article->coverUrl()) style="background-image:url('{{ $src }}')" @endif>
                        @if ($article->category)
                            <span class="tag">{{ $article->category->name }}</span>
                        @endif
                    </div>
                    <div class="ncard-body">
                        <h3>{{ $article->title }}</h3>
                        @if ($article->summary)
                            <p>{{ \Illuminate\Support\Str::limit($article->summary, 120) }}</p>
                        @endif
                        <div class="ncard-meta">
                            <span>@jalali($article->published_at, 'Y/m/d H:i')</span>
                            <span>مطالعه خبر</span>
                        </div>
                    </div>
                </a>
            @empty
                <p class="meta">خبر منتشرشده‌ای یافت نشد.</p>
            @endforelse
        </div>
        {{ $articles->links('public.partials.pagination') }}
    </div>
@endsection
