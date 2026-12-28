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
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label @if ($inputId) for="{{ $inputId }}" @endif class="block text-sm font-medium text-sk-secondary">
            {{ $label }}
        </label>
    @endif

    <input
        type="{{ $type }}"
        @if ($name) name="{{ $name }}" @endif
        @if ($inputId) id="{{ $inputId }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => 'sk-input']) }}
    >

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
