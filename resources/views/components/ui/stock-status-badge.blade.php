@props(['item'])

@php
    $quantity = (string) ($item->quantity_on_hand ?? '0');
    $reorder = (string) ($item->reorder_level ?? '0');
    $belowReorder = bccomp($quantity, $reorder, 2) < 0;
    $zeroStock = bccomp($quantity, '0', 2) === 0;
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-1.5', 'data-stock-status' => $belowReorder ? 'below' : 'ok']) }}>
    <x-ui.status-badge :tone="$belowReorder ? 'warning' : 'success'" :dot="true">
        {{ $belowReorder ? 'Below reorder' : 'OK' }}
    </x-ui.status-badge>
    @if ($zeroStock)
        <span class="text-xs text-[var(--ink-subtle)]">Zero stock</span>
    @endif
</span>
