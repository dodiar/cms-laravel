@extends('layouts.public')

@section('title', $page->title . ' - ' . config('app.name', 'CMS Laravel'))

@section('page_header')
    <x-public.breadcrumb :items="[
        ['label' => 'Beranda', 'url' => route('public.home')],
        ['label' => $page->title],
    ]" />
    <h1 class="page-title">{{ $page->title }}</h1>
@endsection

@section('content')
    <article class="article-detail">
        <div class="article-meta">
            @if ($page->author)
                <span>Oleh <strong>{{ $page->author->name }}</strong></span>
            @endif

            @if ($page->published_at)
                <time datetime="{{ $page->published_at->toDateString() }}">
                    {{ $page->published_at->translatedFormat('d M Y') }}
                </time>
            @endif
        </div>

        <div class="article-body">{{ $page->body }}</div>

        <a href="{{ route('public.home') }}" class="btn btn-outline">
            &larr; Kembali ke Beranda
        </a>
    </article>
@endsection
