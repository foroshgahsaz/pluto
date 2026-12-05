@extends('public.layout')

@section('title', $category->name.' — '.$branding['title'])

@section('content')
    @include('public.partials.page-banner', [
        'site' => $site,
        'title' => $category->name,
        'lead' => $category->description,
        'crumbs' => [['label' => $category->name]],
    ])
    <div class="container page-body">
        <div class="cards">
            @forelse ($articles as $article)
                <a class="ncard" href="{{ route('public.article', [$site, $article->slug]) }}">
                    <div class="ncard-img" @if ($src = $article->coverUrl()) style="background-image:url('{{ $src }}')" @endif></div>
                    <div class="ncard-body">
                        <h3>{{ $article->title }}</h3>
                        @if ($article->summary)
                            <p>{{ \Illuminate\Support\Str::limit($article->summary, 120) }}</p>
                        @endif
                        <div class="ncard-meta">
                            <span>@jalali($article->published_at, 'Y/m/d')</span>
                            <span>مطالعه خبر</span>
                        </div>
                    </div>
                </a>
            @empty
                <p class="meta">خبری در این دسته نیست.</p>
            @endforelse
        </div>
        {{ $articles->links('public.partials.pagination') }}
    </div>
@endsection
