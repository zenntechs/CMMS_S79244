@props(['criticality'])

@php
    $tone = match ($criticality) {
        \App\Enums\Criticality::Critical => 'danger',
        \App\Enums\Criticality::High => 'warning',
        \App\Enums\Criticality::Medium => 'info',
        default => 'neutral',
    };
@endphp

<x-ui.status-badge :tone="$tone" :dot="true">{{ $criticality->label() }}</x-ui.status-badge>
