@extends('layouts.public')

@section('title', config('app.name', 'CMS Laravel') . ' - Beranda')

@section('page_header')
    <x-public.breadcrumb :items="[['label' => 'Beranda']]" />
    <h1 class="page-title">{{ config('app.name', 'CMS Laravel') }}</h1>
    <p class="page-subtitle">
        Temukan artikel terbaru, jelajahi kategori, dan baca informasi resmi kami.
    </p>
@endsection

@section('content')
    <section class="section-block" aria-labelledby="home-search-heading">
        <h2 id="home-search-heading" class="sr-only">Pencarian Artikel</h2>
        <form action="{{ route('public.posts.index') }}" method="get" class="search-bar" role="search">
            <label for="home-search-input" class="sr-only">Cari artikel</label>
            <input
                id="home-search-input"
                type="search"
                name="search"
                class="search-input"
                placeholder="Cari artikel berdasarkan judul atau ringkasan..."
            >
            <button type="submit" class="btn btn-primary">Cari Artikel</button>
        </form>
    </section>

    <section class="section-block" aria-labelledby="section-artikel-heading">
        <div class="section-header">
            <h2 id="section-artikel-heading">Artikel Terbaru</h2>
            <a href="{{ route('public.posts.index') }}" class="btn btn-outline">Lihat Semua Artikel</a>
        </div>

        @if ($posts->isNotEmpty())
            <div class="post-grid">
                @foreach ($posts as $post)
                    <x-public.post-card :post="$post" />
                @endforeach
            </div>
        @else
            <x-public.empty-state
                title="Belum ada artikel terbit"
                description="Artikel yang telah dipublikasikan akan tampil di sini."
            />
        @endif
    </section>

    @if ($categories->isNotEmpty())
        <section class="section-block" aria-labelledby="section-kategori-heading">
            <div class="section-header">
                <h2 id="section-kategori-heading">Kategori</h2>
            </div>
            <div class="filter-pills">
                @foreach ($categories as $category)
                    <x-public.badge :href="route('public.posts.index', ['category' => $category->slug])" variant="neutral">
                        {{ $category->name }}
                    </x-public.badge>
                @endforeach
            </div>
        </section>
    @endif

    @if ($pages->isNotEmpty())
        <section class="section-block" aria-labelledby="section-halaman-heading">
            <div class="section-header">
                <h2 id="section-halaman-heading">Halaman Informasi</h2>
                <a href="{{ route('public.pages.index') }}" class="btn btn-outline">Lihat Semua Halaman</a>
            </div>
            <div class="filter-pills">
                @foreach ($pages as $page)
                    <a href="{{ route('public.pages.show', $page->slug) }}" class="btn btn-outline">
                        {{ $page->title }}
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
