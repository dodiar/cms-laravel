@props([
    'variant' => 'accent',
    'href' => null,
])

@php
    $classes = match ($variant) {
        'neutral' => 'badge badge-neutral',
        default => 'badge badge-accent',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <span {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </span>
@endif
