@extends('public.layout')

@section('title', 'جستجو — '.$branding['title'])

@section('content')
    @include('public.partials.page-banner', [
        'site' => $site,
        'title' => 'جستجو',
        'lead' => $term === '' ? 'عبارت جستجو را وارد کنید.' : 'نتایج برای «'.$term.'»',
        'crumbs' => [['label' => 'جستجو']],
    ])
    <div class="container page-body">
        @if ($term !== '')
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
                    <p class="meta">نتیجه‌ای پیدا نشد.</p>
                @endforelse
            </div>
            @if ($articles)
                {{ $articles->withQueryString()->links('public.partials.pagination') }}
            @endif
        @endif
    </div>
@endsection
