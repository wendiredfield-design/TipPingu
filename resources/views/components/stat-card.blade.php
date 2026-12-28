@props([
    'label',
    'value',
    'hint' => null,
    'variant' => 'default',
])

@php
    $accentClasses = match ($variant) {
        'primary', 'red' => 'border-sk-red-bright/40 bg-gradient-to-br from-sk-card via-sk-card to-[#280B0D]',
        'success' => 'border-emerald-500/35 bg-gradient-to-br from-sk-card via-sk-card to-[#0D2116]',
        'liability' => 'border-sk-pending/35 bg-gradient-to-br from-sk-card via-sk-card to-[#231D0B]',
        default => 'border-sk-border bg-sk-card',
    };

    $valueClasses = match ($variant) {
        'primary', 'red' => 'text-[#FF6B77]',
        'success' => 'text-emerald-400',
        'liability' => 'text-[#FDE047]',
        default => 'text-sk-text',
    };
@endphp

<article {{ $attributes->merge(['class' => "rounded-2xl border p-5 {$accentClasses}"]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-xs font-medium uppercase tracking-wider text-sk-secondary">{{ $label }}</p>
        @isset($badge)
            {{ $badge }}
        @endisset
    </div>

    <p class="mt-2.5 text-2xl font-bold tracking-tight sm:text-3xl {{ $valueClasses }}">{{ $value }}</p>

    @if ($hint)
        <p class="mt-2 text-xs leading-relaxed text-sk-secondary">{{ $hint }}</p>
    @endif

    @if (! $slot->isEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</article>
