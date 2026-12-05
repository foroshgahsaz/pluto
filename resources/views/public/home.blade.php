@extends('public.layout')

@section('title', $branding['meta_title'])

@section('content')
    @if (! empty($blocks))
        @include('public.partials.render-blocks', ['blocks' => $blocks, 'site' => $site])
    @else
        <section class="section">
            <div class="container">
                <div class="section-head"><h2 class="section-title">آخرین اخبار</h2></div>
                <p class="meta">بخش‌های صفحه اصلی هنوز پیکربندی نشده‌اند.</p>
            </div>
        </section>
    @endif
@endsection
