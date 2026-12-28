@props([
    'id',
    'title' => 'Konfirmasi',
    'maxWidth' => 'max-w-md',
])

<div
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    hidden
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
>
    <div
        class="fixed inset-0 bg-black/80 backdrop-blur-xs"
        aria-hidden="true"
        data-sk-modal-close
    ></div>

    <div class="relative z-10 w-full {{ $maxWidth }} rounded-2xl border border-sk-border-strong bg-sk-card p-6 shadow-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-sk-border pb-4">
            <h2 id="{{ $id }}-title" class="text-base font-semibold text-sk-text">{{ $title }}</h2>
            <button
                type="button"
                class="sk-btn sk-btn-ghost -mr-2 -mt-1 p-1.5 text-sk-secondary hover:text-sk-text"
                aria-label="Tutup dialog"
                data-sk-modal-close
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="mt-4 text-sm leading-relaxed text-sk-secondary">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="mt-6 flex flex-wrap items-center justify-end gap-2 border-t border-sk-border pt-4">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
