@extends('layouts.app')

@section('title', $spareItem->code)

@section('content')
    @php
        $quantity = (string) $spareItem->quantity_on_hand;
        $reorder = (string) $spareItem->reorder_level;
        $belowReorder = bccomp($quantity, $reorder, 2) < 0;
        $isZero = bccomp($quantity, '0', 2) === 0;
        $scaleMax = max((float) $quantity, (float) $reorder);
        $currentPercent = $scaleMax > 0 ? min(100, ((float) $quantity / $scaleMax) * 100) : 0;
        $reorderPercent = $scaleMax > 0 ? min(100, ((float) $reorder / $scaleMax) * 100) : 0;
        $receiptKey = old('quantity') !== null ? old('idempotency_key') : (string) \Illuminate\Support\Str::uuid();
        $adjustmentKey = old('quantity_delta') !== null ? old('idempotency_key') : (string) \Illuminate\Support\Str::uuid();
    @endphp

    <x-ui.page-header
        :title="$spareItem->code"
        :description="$spareItem->description"
        :breadcrumbs="['Spare parts' => route('spares.index'), $spareItem->code => null]"
    >
        <x-slot:actions>
            @can('update', $spareItem)
                <x-ui.button :href="route('spares.edit', $spareItem)" variant="secondary">Edit master data</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat-card label="On hand" :value="number_format((float) $spareItem->quantity_on_hand, 2).' '.$spareItem->unit" hint="Authoritative stored balance" icon="spares" />
            <x-ui.stat-card label="Reorder level" :value="number_format((float) $spareItem->reorder_level, 2).' '.$spareItem->unit" hint="Strictly below triggers a warning" icon="readings" />
            <div class="app-card p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Stock status</p>
                <div class="mt-2">
                    @if (! $spareItem->is_active)
                        <x-ui.status-badge tone="neutral" :dot="true">Inactive</x-ui.status-badge>
                    @elseif ($belowReorder)
                        <x-ui.status-badge tone="warning" :dot="true">Below reorder</x-ui.status-badge>
                    @else
                        <x-ui.status-badge tone="success" :dot="true">OK</x-ui.status-badge>
                    @endif
                </div>
                <p class="mt-2 text-sm text-[var(--ink-muted)]">
                    @if ($belowReorder)
                        On hand is strictly below the reorder level.
                    @else
                        On hand is at or above the reorder level.
                    @endif
                </p>
            </div>
            <div class="app-card p-5">
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Item state</p>
                <div class="mt-2">
                    <x-ui.status-badge :tone="$spareItem->is_active ? 'success' : 'neutral'" :dot="true">{{ $spareItem->is_active ? 'Active' : 'Inactive' }}</x-ui.status-badge>
                </div>
                <p class="mt-2 text-sm text-[var(--ink-muted)]">{{ $spareItem->is_active ? 'Available for issue to active work orders.' : 'Inactive items cannot be issued.' }}</p>
            </div>
        </div>

        <x-ui.card>
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Stock position</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Current stored balance against the reorder threshold.</p>
                </div>
                <x-ui.stock-status-badge :item="$spareItem" />
            </div>

            @if ($scaleMax > 0)
                <div class="mt-4">
                    <div class="relative h-3 overflow-hidden rounded-full bg-[var(--surface-muted)]" role="img" aria-label="On hand {{ number_format((float) $spareItem->quantity_on_hand, 2) }} {{ $spareItem->unit }}, reorder level {{ number_format((float) $spareItem->reorder_level, 2) }} {{ $spareItem->unit }}">
                        <div @class([
                            'h-full rounded-full',
                            'bg-[var(--warning)]' => $belowReorder && $spareItem->is_active,
                            'bg-[var(--success)]' => ! $belowReorder && $spareItem->is_active,
                            'bg-[var(--ink-subtle)]' => ! $spareItem->is_active,
                        ]) style="width: {{ $currentPercent }}%"></div>
                        @if ((float) $reorder > 0)
                            <span class="absolute top-0 h-full w-0.5 bg-[var(--ink)]" style="left: calc({{ $reorderPercent }}% - 1px)" aria-hidden="true"></span>
                        @endif
                    </div>
                    <div class="mt-2 flex flex-wrap justify-between gap-2 text-xs text-[var(--ink-subtle)]">
                        <span>0 {{ $spareItem->unit }}</span>
                        @if ((float) $reorder > 0)
                            <span>Reorder at {{ number_format((float) $spareItem->reorder_level, 2) }} {{ $spareItem->unit }}</span>
                        @else
                            <span>No reorder level set</span>
                        @endif
                        <span>Shared scale: 0–{{ number_format($scaleMax, 2) }} {{ $spareItem->unit }}</span>
                    </div>
                    <p class="mt-2 text-xs text-[var(--ink-subtle)]">The shared scale shows the larger of on-hand and reorder level. It is not a maximum storage capacity.</p>
                </div>
            @else
                <p class="mt-3 text-sm text-[var(--ink-muted)]">On hand and reorder level are both zero. Under the strict comparison rule this item is not below reorder.</p>
            @endif

            @if ($isZero)
                <p class="mt-3 text-xs text-[var(--ink-subtle)]">Zero stock is reported separately; it does not change the authoritative reorder comparison.</p>
            @endif
        </x-ui.card>

        @if ($errors->any())
            <x-ui.alert tone="danger">
                <p class="font-medium">The stock movement could not be completed.</p>
                <ul class="mt-1 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @can('receive', $spareItem)
            <div class="grid gap-4 lg:grid-cols-2">
                <form method="POST" action="{{ route('spares.receipt', $spareItem) }}" class="app-card space-y-4 p-5" onsubmit="const button=this.querySelector('button[type=submit]'); if(button){button.disabled=true;button.textContent='Processing...';}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $receiptKey }}">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--ink)]">Receive stock</h2>
                        <p class="mt-1 text-sm text-[var(--ink-muted)]">Adds the stated quantity to the stored balance. Use this for deliveries and replenishment.</p>
                    </div>
                    <div>
                        <label for="receipt_quantity" class="app-label">Quantity received ({{ $spareItem->unit }}) <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="quantity" id="receipt_quantity" value="{{ old('quantity') }}" required class="app-input mt-1.5">
                    </div>
                    <div>
                        <label for="receipt_reason" class="app-label">Reason (optional)</label>
                        <input type="text" name="reason" id="receipt_reason" value="{{ old('reason') }}" class="app-input mt-1.5">
                    </div>
                    <x-ui.button type="submit" variant="primary">Receive stock</x-ui.button>
                </form>

                <form method="POST" action="{{ route('spares.adjustment', $spareItem) }}" class="app-card space-y-4 p-5" onsubmit="const button=this.querySelector('button[type=submit]'); if(button){button.disabled=true;button.textContent='Processing...';}">
                    @csrf
                    <input type="hidden" name="idempotency_key" value="{{ $adjustmentKey }}">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--ink)]">Adjust stock</h2>
                        <p class="mt-1 text-sm text-[var(--ink-muted)]">Applies a signed correction to the stored balance. Use a negative value to reduce stock; a reason is required.</p>
                    </div>
                    <div>
                        <label for="adjustment_quantity_delta" class="app-label">Quantity delta (+/- {{ $spareItem->unit }}) <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                        <input type="number" step="0.01" name="quantity_delta" id="adjustment_quantity_delta" value="{{ old('quantity_delta') }}" required class="app-input mt-1.5">
                    </div>
                    <div>
                        <label for="adjustment_reason" class="app-label">Reason <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                        <input type="text" name="reason" id="adjustment_reason" value="{{ old('reason') }}" required minlength="5" class="app-input mt-1.5">
                        <p class="app-help">Minimum 5 characters.</p>
                    </div>
                    <x-ui.button type="submit" variant="secondary">Apply adjustment</x-ui.button>
                </form>
            </div>
        @endcan

        <section class="app-card overflow-hidden" aria-labelledby="movement-history-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="movement-history-heading" class="text-sm font-semibold text-[var(--ink)]">Movement history</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Recorded receipts, issues and adjustments, newest first. Balances are shown as recorded at the time of each movement.</p>
                </div>
            </div>

            @if ($spareItem->movements->isEmpty())
                <x-ui.empty-state title="No movements recorded." description="Receipts, adjustments and issues will appear here with their balance after each movement." />
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col" class="hidden sm:table-cell">Occurred</th>
                                <th scope="col">Type</th>
                                <th scope="col" class="text-right">Delta</th>
                                <th scope="col" class="text-right">Balance</th>
                                <th scope="col" class="hidden md:table-cell">Work order</th>
                                <th scope="col" class="hidden lg:table-cell">Actor</th>
                                <th scope="col" class="hidden xl:table-cell">Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($spareItem->movements as $movement)
                                <tr>
                                    <td class="hidden whitespace-nowrap sm:table-cell">{{ $movement->occurred_at->format('Y-m-d H:i') }}</td>
                                    <td>
                                        <x-ui.movement-type-badge :type="$movement->movement_type" />
                                        <span class="mt-1 block whitespace-nowrap text-xs text-[var(--ink-subtle)] sm:hidden">{{ $movement->occurred_at->format('Y-m-d H:i') }}</span>
                                    </td>
                                    <td class="whitespace-nowrap text-right font-medium {{ (float) $movement->quantity_delta < 0 ? 'text-[var(--danger)]' : 'text-[var(--ink)]' }}">
                                        {{ (float) $movement->quantity_delta > 0 ? '+' : '' }}{{ number_format((float) $movement->quantity_delta, 2) }} {{ $spareItem->unit }}
                                    </td>
                                    <td class="whitespace-nowrap text-right">{{ number_format((float) $movement->balance_after, 2) }} {{ $spareItem->unit }}</td>
                                    <td class="hidden md:table-cell">
                                        @if ($movement->workOrder)
                                            <a href="{{ route('work-orders.show', $movement->workOrder) }}">{{ $movement->workOrder->reference }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $movement->actor->name }}</td>
                                    <td class="hidden xl:table-cell">{{ $movement->reason ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
