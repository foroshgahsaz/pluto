@extends('public.layout')

@section('title', $form->title.' — '.$branding['title'])

@include('public.forms.assets')

@section('content')
    <h1 class="page-title">{{ $form->title }}</h1>
    @if ($form->description)
        <p class="meta" style="margin-bottom:1.2rem;">{{ $form->description }}</p>
    @endif

    @if ($submitted)
        <div class="form-panel">
            <div class="success-box">
                {{ $form->success_message ?: 'فرم با موفقیت ثبت شد.' }}
            </div>
            <a class="cta" href="{{ route('public.home', $site) }}">بازگشت به صفحه اصلی</a>
        </div>
    @else
        @include('public.forms.panel', ['form' => $form, 'site' => $site, 'returnTo' => false])
    @endif
@endsection
