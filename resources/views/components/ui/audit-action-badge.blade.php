@props(['action'])

@php
    $value = (string) $action;
    $labels = [
        'work_order.closed' => 'Work order closed',
        'work_order.created' => 'Work order created',
        'work_order.started' => 'Work order started',
        'work_order.submitted' => 'Work order submitted',
        'work_order.returned' => 'Work order returned',
        'plan.baseline_advanced' => 'Maintenance baseline advanced',
        'spare.issued' => 'Spare part issued',
        'spare.received' => 'Spare part received',
        'spare.adjusted' => 'Spare stock adjusted',
    ];
    $label = $labels[$value] ?? \Illuminate\Support\Str::headline(str_replace(['.', '_', '-'], ' ', $value));
    $tone = match (true) {
        str_contains($value, 'closed'), str_contains($value, 'advanced'), str_contains($value, 'received') => 'success',
        str_contains($value, 'returned'), str_contains($value, 'adjusted') => 'warning',
        str_contains($value, 'submitted') => 'info',
        default => 'neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5']) }}>
    <x-ui.status-badge :tone="$tone">{{ $label }}</x-ui.status-badge>
    @if ($label !== $value)
        <code class="text-xs text-[var(--ink-subtle)]">{{ $value }}</code>
    @endif
</span>
