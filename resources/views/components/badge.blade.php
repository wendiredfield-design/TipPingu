@props([
    'variant' => 'neutral',
    'size' => 'sm',
])

@php
    $variants = [
        'primary' => 'border-sk-magenta/40 bg-sk-magenta/12 text-[#FF8FF0]',
        'violet' => 'border-sk-violet/40 bg-sk-purple/15 text-sk-violet',
        'pending' => 'border-sk-pending/40 bg-sk-pending/12 text-[#FAD27B]',
        'liability' => 'border-sk-pending/45 bg-[#261D12] text-[#FAD27B]',
        'danger' => 'border-sk-danger/40 bg-sk-danger/12 text-[#FF9CB0]',
        'neutral' => 'border-sk-border bg-sk-elevated text-sk-secondary',
    ];

    $sizes = [
        'xs' => 'px-2 py-0.5 text-[10px]',
        'sm' => 'px-2.5 py-1 text-xs',
    ];

    $variantClass = $variants[$variant] ?? $variants['neutral'];
    $sizeClass = $sizes[$size] ?? $sizes['sm'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border font-semibold leading-none {$variantClass} {$sizeClass}"]) }}>
    {{ $slot }}
</span>
