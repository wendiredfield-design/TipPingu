@props([
    'size' => 'md',
    'showText' => true,
    'showTagline' => false,
    'href' => null,
    'centered' => false,
])

@php
    $imgSize = match ($size) {
        'xs' => 'h-7 w-7',
        'sm' => 'h-9 w-9',
        'lg' => 'h-14 w-14',
        'xl' => 'h-20 w-20',
        default => 'h-10 w-10',
    };

    $textSize = match ($size) {
        'xs' => 'text-xs',
        'sm' => 'text-base',
        'lg' => 'text-xl',
        'xl' => 'text-2xl',
        default => 'text-lg',
    };

    $containerClasses = 'inline-flex items-center gap-2.5 ' . ($centered ? 'flex-col justify-center gap-2 text-center' : '');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $containerClasses . ' group focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sk-red-bright']) }}>
        <img
            src="{{ asset('assets/tippingu-logo.png') }}"
            alt="Logo TipPingu"
            class="{{ $imgSize }} shrink-0 object-contain drop-shadow-[0_4px_12px_rgba(227,38,54,0.3)] transition-transform duration-200 group-hover:scale-105"
            width="64"
            height="64"
            decoding="async"
        >
        @if ($showText)
            <span class="flex min-w-0 flex-col leading-none">
                <span class="{{ $textSize }} font-extrabold tracking-tight text-sk-text">
                    <span class="tp-wordmark-accent">Tip</span>Pingu
                </span>
                @if ($showTagline)
                    <span class="mt-1 text-[10px] font-medium tracking-[0.14em] text-sk-muted uppercase">Platform Dukungan Kreator</span>
                @endif
            </span>
        @endif
    </a>
@else
    <span {{ $attributes->merge(['class' => $containerClasses]) }}>
        <img
            src="{{ asset('assets/tippingu-logo.png') }}"
            alt="Logo TipPingu"
            class="{{ $imgSize }} shrink-0 object-contain drop-shadow-[0_4px_12px_rgba(227,38,54,0.3)]"
            width="64"
            height="64"
            decoding="async"
        >
        @if ($showText)
            <span class="flex min-w-0 flex-col leading-none">
                <span class="{{ $textSize }} font-extrabold tracking-tight text-sk-text">
                    <span class="tp-wordmark-accent">Tip</span>Pingu
                </span>
                @if ($showTagline)
                    <span class="mt-1 text-[10px] font-medium tracking-[0.14em] text-sk-muted uppercase">Platform Dukungan Kreator</span>
                @endif
            </span>
        @endif
    </span>
@endif
