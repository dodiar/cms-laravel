@props([
    'title' => 'Belum ada konten',
    'description' => 'Konten yang Anda cari belum tersedia saat ini.',
])

<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <h2 class="empty-state-title">{{ $title }}</h2>
    <p class="empty-state-description">{{ $description }}</p>
    @if ($slot->isNotEmpty())
        <div>{{ $slot }}</div>
    @endif
</div>
