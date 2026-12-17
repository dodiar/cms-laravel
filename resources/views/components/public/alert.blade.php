@props([
    'type' => 'info',
])

@php
    $classes = match ($type) {
        'success' => 'alert alert-success',
        'warning' => 'alert alert-warning',
        'error' => 'alert alert-error',
        default => 'alert alert-info',
    };

    $role = in_array($type, ['error', 'warning'], true) ? 'alert' : 'status';
@endphp

<div {{ $attributes->merge(['class' => $classes, 'role' => $role]) }}>
    {{ $slot }}
</div>
