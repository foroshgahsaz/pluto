@extends('public.layout')

@section('title', $page->title.' — '.$branding['title'])

@include('public.forms.assets')

@section('content')
    <h1 class="page-title">{{ $page->title }}</h1>
    <div class="prose">{!! app(\App\Services\Forms\ExpandFormShortcodes::class)->inHtml($page->body, $site) !!}</div>
@endsection
