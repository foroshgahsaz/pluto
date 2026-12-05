@extends('public.layout')

@section('title', $form->title.' — '.$branding['title'])

@include('public.forms.assets')

@section('content')
    @include('public.partials.page-banner', [
        'site' => $site,
        'title' => $form->title,
        'lead' => $form->description,
        'crumbs' => [['label' => $form->title]],
    ])
    <div class="container page-body">
        @if ($submitted)
            <div class="form-panel">
                <div class="success-box">
                    {{ $form->success_message ?: 'فرم با موفقیت ثبت شد.' }}
                </div>
                <a class="cta" href="{{ $site->publicHomeUrl() }}">بازگشت به صفحه اصلی</a>
            </div>
        @else
            @include('public.forms.panel', ['form' => $form, 'site' => $site, 'returnTo' => false])
        @endif
    </div>
@endsection
