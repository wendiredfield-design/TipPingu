@props([
    'label',
    'value',
    'hint' => null,
    'variant' => 'default',
])

@php
    $accentClasses = match ($variant) {
        'primary' => 'border-sk-violet/35 bg-gradient-to-br from-sk-card via-sk-card to-[#24132C]',
        'magenta' => 'border-sk-magenta/35 bg-gradient-to-br from-sk-card via-sk-card to-[#29112A]',
        'liability' => 'border-sk-pending/35 bg-gradient-to-br from-sk-card via-sk-card to-[#241C14]',
        default => 'border-sk-border bg-sk-card',
    };

    $valueClasses = match ($variant) {
        'primary' => 'text-sk-violet',
        'magenta' => 'text-[#FF6BE9]',
        'liability' => 'text-[#F8C868]',
        default => 'text-white',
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
