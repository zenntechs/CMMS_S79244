@props(['state'])

@php
    $value = $state instanceof \App\Enums\WorkOrderState ? $state->value : (string) $state;
    $label = $state instanceof \App\Enums\WorkOrderState ? $state->label() : \Illuminate\Support\Str::headline($value);
    $tone = match ($value) {
        'open' => 'neutral',
        'in_progress' => 'info',
        'submitted' => 'warning',
        'closed' => 'success',
        default => 'neutral',
    };
@endphp

<x-ui.status-badge :tone="$tone" :dot="true">{{ $label }}</x-ui.status-badge>
