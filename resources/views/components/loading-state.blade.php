@props([
    'label' => 'Memuat data...',
])

<div role="status" aria-live="polite" {{ $attributes->merge(['class' => 'flex items-center justify-center gap-3 rounded-2xl border border-sk-border bg-sk-card/70 px-6 py-8 text-sm text-sk-secondary']) }}>
    <svg class="h-5 w-5 animate-spin text-sk-red-bright" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
    </svg>
    <span>{{ $label }}</span>
</div>
