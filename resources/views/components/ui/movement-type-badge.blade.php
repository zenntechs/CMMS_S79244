@props(['type'])

@php
    $value = $type instanceof \App\Enums\MovementType ? $type->value : (string) $type;
    $label = match ($value) {
        'receipt' => 'Receipt',
        'issue' => 'Issue',
        'adjustment' => 'Adjustment',
        'return' => 'Return',
        default => \Illuminate\Support\Str::headline($value),
    };
    $tone = match ($value) {
        'receipt', 'return' => 'success',
        'issue' => 'info',
        'adjustment' => 'warning',
        default => 'neutral',
    };
@endphp

<x-ui.status-badge :tone="$tone" :dot="true">{{ $label }}</x-ui.status-badge>
