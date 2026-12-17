@extends('layouts.public')

@section('title', $post->title . ' - ' . config('app.name', 'CMS Laravel'))
@section('meta_description', $post->excerpt ?? $post->title)

@section('page_header')
    <x-public.breadcrumb :items="[
        ['label' => 'Beranda', 'url' => route('public.home')],
        ['label' => 'Artikel', 'url' => route('public.posts.index')],
        ['label' => $post->title],
    ]" />
    <h1 class="page-title">{{ $post->title }}</h1>
    @if ($post->excerpt)
        <p class="page-subtitle">{{ $post->excerpt }}</p>
    @endif
@endsection

@section('content')
    <article class="article-detail">
        <div class="article-meta">
            @if ($post->category)
                <x-public.badge :href="route('public.posts.index', ['category' => $post->category->slug])" variant="accent">
                    {{ $post->category->name }}
                </x-public.badge>
            @endif

            @if ($post->author)
                <span>Oleh <strong>{{ $post->author->name }}</strong></span>
            @endif

            @if ($post->published_at)
                <time datetime="{{ $post->published_at->toDateString() }}">
                    {{ $post->published_at->translatedFormat('d M Y') }}
                </time>
            @endif
        </div>

        <div class="article-cover">
            @if ($post->coverMedia)
                <img
                    src="{{ $post->coverMedia->publicUrl() }}"
                    alt="{{ $post->title }}"
                >
            @else
                <div class="article-cover-fallback">
                    Gambar sampul tidak tersedia untuk artikel ini.
                </div>
            @endif
        </div>

        <div class="article-body">{{ $post->body }}</div>

        @if ($post->tags->isNotEmpty())
            <div class="article-tags" aria-label="Tag artikel">
                <span>Tag:</span>
                @foreach ($post->tags as $tag)
                    <x-public.badge :href="route('public.posts.index', ['tag' => $tag->slug])" variant="neutral">
                        #{{ $tag->name }}
                    </x-public.badge>
                @endforeach
            </div>
        @endif

        <a href="{{ route('public.posts.index') }}" class="btn btn-outline">
            &larr; Kembali ke Daftar Artikel
        </a>
    </article>
@endsection
