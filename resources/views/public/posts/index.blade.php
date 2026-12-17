@extends('layouts.public')

@section('title', 'Daftar Artikel - ' . config('app.name', 'CMS Laravel'))

@section('page_header')
    <x-public.breadcrumb :items="[
        ['label' => 'Beranda', 'url' => route('public.home')],
        ['label' => 'Artikel'],
    ]" />
    <h1 class="page-title">Artikel</h1>
    <p class="page-subtitle">
        Jelajahi artikel terbaru berdasarkan kata kunci, kategori, atau tag.
    </p>
@endsection

@section('content')
    <form action="{{ route('public.posts.index') }}" method="get" class="search-bar" role="search">
        <label for="posts-search-input" class="sr-only">Kata kunci pencarian</label>
        <input
            id="posts-search-input"
            type="search"
            name="search"
            value="{{ $search }}"
            class="search-input"
            placeholder="Cari judul atau ringkasan artikel..."
        >

        <label for="posts-category-select" class="sr-only">Filter kategori</label>
        <select id="posts-category-select" name="category" class="filter-select">
            <option value="">Semua Kategori</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}" @selected($categorySlug === $category->slug)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <label for="posts-tag-select" class="sr-only">Filter tag</label>
        <select id="posts-tag-select" name="tag" class="filter-select">
            <option value="">Semua Tag</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag->slug }}" @selected($tagSlug === $tag->slug)>
                    {{ $tag->name }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="btn btn-primary">Terapkan</button>

        @if ($search !== '' || $categorySlug !== '' || $tagSlug !== '')
            <a href="{{ route('public.posts.index') }}" class="btn btn-outline">Reset</a>
        @endif
    </form>

    @if ($posts->isNotEmpty())
        <div class="post-grid">
            @foreach ($posts as $post)
                <x-public.post-card :post="$post" />
            @endforeach
        </div>

        <x-public.pagination :paginator="$posts" />
    @else
        <x-public.empty-state
            title="Artikel tidak ditemukan"
            description="Tidak ada artikel terbit yang cocok dengan kriteria pencarian atau filter Anda."
        >
            @if ($search !== '' || $categorySlug !== '' || $tagSlug !== '')
                <a href="{{ route('public.posts.index') }}" class="btn btn-outline">Lihat Semua Artikel</a>
            @endif
        </x-public.empty-state>
    @endif
@endsection
