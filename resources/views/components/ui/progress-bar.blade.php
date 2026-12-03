@props(['value' => null, 'tone' => 'primary', 'label' => null])

@php
    $tones = ['primary', 'success', 'warning', 'danger', 'info'];
    $resolvedTone = in_array($tone, $tones, true) ? $tone : 'primary';
    $percentage = $value === null ? null : max(0, min(100, (float) $value));
@endphp

@if ($percentage !== null)
    <div {{ $attributes }}>
        @if ($label)
            <div class="mb-1.5 flex items-center justify-between gap-3 text-xs text-[var(--ink-muted)]">
                <span>{{ $label }}</span>
                <span class="font-semibold text-[var(--ink)]">{{ number_format($percentage, 0) }}%</span>
            </div>
        @endif
        <div
            class="progress-track"
            role="progressbar"
            aria-valuenow="{{ round($percentage) }}"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-label="{{ $label ?? 'Progress' }}"
        >
            <div class="progress-fill progress-fill-{{ $resolvedTone }}" style="width: {{ $percentage }}%"></div>
        </div>
    </div>
@endif
