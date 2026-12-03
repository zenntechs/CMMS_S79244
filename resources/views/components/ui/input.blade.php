@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'error' => null, 'hint' => null, 'required' => false])

@php
    $id = $attributes->get('id', $name);
    $describedBy = trim(($hint ? $id . '-hint ' : '') . ($error ? $id . '-error' : ''));
@endphp

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="app-label">
            {{ $label }}
            @if ($required)
                <span class="text-[var(--danger)]" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($value !== null) value="{{ old($name, $value) }}" @endif
        @if ($required) required @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except(['class', 'id'])->merge(['class' => 'app-input' . ($label ? ' mt-1.5' : '')]) }}
    >

    @if ($hint)
        <p id="{{ $id }}-hint" class="app-help">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="app-error">{{ $error }}</p>
    @endif
</div>
