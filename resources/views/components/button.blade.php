@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'sk-btn-secondary',
        'ghost' => 'sk-btn-ghost',
        'danger' => 'sk-btn-danger',
        default => 'sk-btn-primary',
    };

    $sizeClass = match ($size) {
        'sm' => 'px-3 py-1.5 text-xs',
        'lg' => 'px-6 py-3 text-sm',
        default => 'px-4 py-2.5 text-sm',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "sk-btn {$variantClass} {$sizeClass}"]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => "sk-btn {$variantClass} {$sizeClass}"]) }}>
        {{ $slot }}
    </button>
@endif
