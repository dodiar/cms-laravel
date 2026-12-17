@props([
    'post',
    'href' => null,
])

@php
    $postUrl = $href ?? route('public.posts.show', $post->slug);
    $coverMedia = $post->coverMedia;
    $category = $post->category;
    $author = $post->author;
    $publishedLabel = $post->published_at?->translatedFormat('d M Y');
@endphp

<article {{ $attributes->merge(['class' => 'post-card']) }}>
    <div class="post-card-media">
        @if ($coverMedia)
            <img
                src="{{ $coverMedia->publicUrl() }}"
                alt="{{ $post->title }}"
                loading="lazy"
            >
        @else
            <div class="post-card-placeholder" aria-hidden="true">
                Tidak ada gambar sampul
            </div>
        @endif
    </div>

    <div class="post-card-body">
        <div class="post-card-meta">
            @if ($category)
                <x-public.badge :href="route('public.posts.index', ['category' => $category->slug])" variant="accent">
                    {{ $category->name }}
                </x-public.badge>
            @endif

            @if ($publishedLabel)
                <time datetime="{{ $post->published_at->toDateString() }}">
                    {{ $publishedLabel }}
                </time>
            @endif
        </div>

        <h3 class="post-card-title">
            <a href="{{ $postUrl }}">{{ $post->title }}</a>
        </h3>

        @if ($post->excerpt)
            <p class="post-card-excerpt">{{ $post->excerpt }}</p>
        @endif

        @if ($author)
            <div class="post-card-footer">
                Oleh <strong>{{ $author->name }}</strong>
            </div>
        @endif
    </div>
</article>
