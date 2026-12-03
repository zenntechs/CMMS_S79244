@props(['state'])

@php
    $tone = match ($state) {
        \App\Enums\DueState::NotDue => 'success',
        \App\Enums\DueState::Due => 'warning',
        \App\Enums\DueState::Overdue => 'danger',
        default => 'neutral',
    };
@endphp

<x-ui.status-badge :tone="$tone" :dot="true">{{ $state->label() }}</x-ui.status-badge>
