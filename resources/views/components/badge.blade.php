@props([
    'variant' => 'neutral',
    'size' => 'sm',
])

@php
    $variants = [
        'primary' => 'border-sk-red-bright/45 bg-sk-red/18 text-[#FF8A93]',
        'red' => 'border-sk-red-bright/45 bg-sk-red/18 text-[#FF8A93]',
        'success' => 'border-emerald-500/40 bg-emerald-500/12 text-emerald-300',
        'pending' => 'border-sk-pending/40 bg-sk-pending/12 text-[#FDE047]',
        'liability' => 'border-sk-pending/45 bg-[#241E0A] text-[#FDE047]',
        'danger' => 'border-sk-danger/50 bg-sk-red/20 text-[#FF8A93]',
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
