@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'hint' => null,
    'error' => null,
])

@php
    $inputId = $id ?? ($name ? 'sk-field-'.$name : null);
    $hasError = filled($error) || ($name && $errors->has($name));
    $errorMessage = $error ?? ($name ? $errors->first($name) : null);
    $describedBy = $hasError && $inputId ? $inputId.'-error' : ($hint && $inputId ? $inputId.'-hint' : null);
    $isPassword = $type === 'password';
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label @if ($inputId) for="{{ $inputId }}" @endif class="block text-sm font-medium text-sk-secondary">
            {{ $label }}
        </label>
    @endif

    @if ($isPassword)
        <div class="relative">
            <input
                type="password"
                @if ($name) name="{{ $name }}" @endif
                @if ($inputId) id="{{ $inputId }}" @endif
                @if ($hasError) aria-invalid="true" @endif
                @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes->merge(['class' => 'sk-input pr-10']) }}
            >
            <button
                type="button"
                aria-label="Tampilkan atau sembunyikan password"
                aria-pressed="false"
                onclick="const inp=this.previousElementSibling;const show=inp.type==='password';inp.type=show?'text':'password';this.setAttribute('aria-pressed',String(show));this.querySelector('[data-eye-open]').classList.toggle('hidden',show);this.querySelector('[data-eye-closed]').classList.toggle('hidden',!show);"
                class="absolute inset-y-0 right-0 flex items-center px-3 text-sk-muted transition hover:text-sk-text focus:outline-none"
            >
                <svg data-eye-open class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z" />
                    <circle cx="12" cy="12" r="3" />
                </svg>
                <svg data-eye-closed class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2.25 2.25 0 003.18 3.18M9.88 5.09A9.77 9.77 0 0112 4.5c6 0 9.75 7.5 9.75 7.5a17.2 17.2 0 01-3.17 4.49M6.53 6.53A17.2 17.2 0 002.25 12s3.75 7.5 9.75 7.5a9.7 9.7 0 004.24-.97" />
                </svg>
            </button>
        </div>
    @else
        <input
            type="{{ $type }}"
            @if ($name) name="{{ $name }}" @endif
            @if ($inputId) id="{{ $inputId }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => 'sk-input']) }}
        >
    @endif

    @if ($hasError && $errorMessage)
        <p @if ($inputId) id="{{ $inputId }}-error" @endif role="alert" class="text-xs text-[#FF8A93]">
            {{ $errorMessage }}
        </p>
    @elseif ($hint)
        <p @if ($inputId) id="{{ $inputId }}-hint" @endif class="text-xs text-sk-muted">
            {{ $hint }}
        </p>
    @endif
</div>
