@props(['status'])

@php
    $tone = match ($status) {
        \App\Enums\ServiceStatus::InService => 'success',
        \App\Enums\ServiceStatus::Standby => 'info',
        default => 'neutral',
    };
@endphp

<x-ui.status-badge :tone="$tone" :dot="true">{{ $status->label() }}</x-ui.status-badge>
