@extends('layouts.public')

@section('title', 'Daftar Halaman - ' . config('app.name', 'CMS Laravel'))

@section('page_header')
    <x-public.breadcrumb :items="[
        ['label' => 'Beranda', 'url' => route('public.home')],
        ['label' => 'Halaman'],
    ]" />
    <h1 class="page-title">Halaman Informasi</h1>
    <p class="page-subtitle">
        Daftar seluruh halaman statis yang telah dipublikasikan.
    </p>
@endsection

@section('content')
    @if ($pages->isNotEmpty())
        <div class="post-grid">
            @foreach ($pages as $page)
                <article class="post-card">
                    <div class="post-card-body">
                        <div class="post-card-meta">
                            @if ($page->published_at)
                                <time datetime="{{ $page->published_at->toDateString() }}">
                                    {{ $page->published_at->translatedFormat('d M Y') }}
                                </time>
                            @endif
                        </div>

                        <h2 class="post-card-title">
                            <a href="{{ route('public.pages.show', $page->slug) }}">{{ $page->title }}</a>
                        </h2>

                        @if ($page->author)
                            <div class="post-card-footer">
                                Oleh <strong>{{ $page->author->name }}</strong>
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <x-public.pagination :paginator="$pages" />
    @else
        <x-public.empty-state
            title="Belum ada halaman terbit"
            description="Halaman statis yang telah dipublikasikan akan tampil di sini."
        />
    @endif
@endsection
