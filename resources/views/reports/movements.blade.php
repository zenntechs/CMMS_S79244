@extends('layouts.app')

@section('title', 'Spare-parts movement report')

@section('content')
    @php
        $hasFilters = collect(['spare_item_id', 'movement_type', 'work_order_id', 'actor_id', 'date_from', 'date_to'])
            ->contains(fn (string $key): bool => request()->filled($key));
        $isTechnician = auth()->user()->isTechnician();
    @endphp

    <x-ui.page-header
        title="Spare-parts movement report"
        description="Recorded receipts, issues, returns and adjustments. Quantities and balances are shown exactly as stored; historical balances are never recalculated."
        :breadcrumbs="['Reports' => route('reports.index'), 'Spare movements' => null]"
    >
        <x-slot:actions>
            <x-ui.button :href="route('reports.movements.export', request()->query())" variant="secondary">Export CSV</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <form method="GET" action="{{ route('reports.movements') }}" class="app-card p-4">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="spare_item_id" class="app-label">Spare item</label>
                    <select id="spare_item_id" name="spare_item_id" class="app-input mt-1.5">
                        <option value="">All spare items</option>
                        @foreach ($spareItems as $spareItem)
                            <option value="{{ $spareItem->id }}" @selected(($filters['spare_item_id'] ?? '') === $spareItem->id)>{{ $spareItem->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="movement_type" class="app-label">Movement type</label>
                    <select id="movement_type" name="movement_type" class="app-input mt-1.5">
                        <option value="">All movement types</option>
                        @foreach (['issue', 'return', 'receipt', 'adjustment'] as $movementType)
                            <option value="{{ $movementType }}" @selected(($filters['movement_type'] ?? '') === $movementType)>{{ ucfirst($movementType) }}</option>
                        @endforeach
                    </select>
                </div>
                @if (! $isTechnician)
                    <div>
                        <label for="work_order_id" class="app-label">Work order</label>
                        <select id="work_order_id" name="work_order_id" class="app-input mt-1.5">
                            <option value="">All work orders</option>
                            @foreach ($workOrders as $workOrder)
                                <option value="{{ $workOrder->id }}" @selected(($filters['work_order_id'] ?? '') === $workOrder->id)>{{ $workOrder->reference }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="actor_id" class="app-label">Actor</label>
                        <select id="actor_id" name="actor_id" class="app-input mt-1.5">
                            <option value="">All actors</option>
                            @foreach ($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected(($filters['actor_id'] ?? '') === $technician->id)>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <x-ui.input name="date_from" label="Occurred from" type="date" :value="$filters['date_from'] ?? ''" />
                <x-ui.input name="date_to" label="Occurred to" type="date" :value="$filters['date_to'] ?? ''" />
                <div class="flex items-end gap-2 md:col-span-2">
                    <x-ui.button type="submit" variant="primary">Apply filters</x-ui.button>
                    <x-ui.button :href="route('reports.movements')" variant="secondary">Reset</x-ui.button>
                </div>
            </div>
            @if ($errors->any())
                <div class="mt-3 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p class="app-error">{{ $error }}</p>
                    @endforeach
                </div>
            @endif
            @if ($isTechnician)
                <p class="mt-3 text-xs text-[var(--ink-subtle)]">Technicians only see movements linked to work orders assigned to them. The export uses the same scope.</p>
            @endif
            <p class="mt-3 text-xs text-[var(--ink-subtle)]">CSV export includes all authorised records matching these filters, not just this page.</p>
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="movements-report-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="movements-report-heading" class="text-sm font-semibold text-[var(--ink)]">Movement register</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($movements->total() > 0)
                            Showing {{ $movements->firstItem() }}–{{ $movements->lastItem() }} of {{ $movements->total() }} {{ \Illuminate\Support\Str::plural('movement', $movements->total()) }}
                        @else
                            No matching movements
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($movements->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No spare movements match the selected filters." description="Try a broader date range, item or movement type.">
                        <x-ui.button :href="route('reports.movements')" variant="secondary" size="sm">Reset filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No spare movements are available." description="Stock receipts, issues, returns and adjustments will appear here once recorded." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col" class="hidden sm:table-cell">Occurred</th>
                                <th scope="col">Item</th>
                                <th scope="col" class="hidden lg:table-cell">Type</th>
                                <th scope="col" class="text-right">Quantity</th>
                                <th scope="col" class="text-right">
                                    <span class="sm:hidden">Balance</span>
                                    <span class="hidden sm:inline">Balance after</span>
                                </th>
                                <th scope="col" class="hidden lg:table-cell">Work order</th>
                                <th scope="col" class="hidden md:table-cell">Actor</th>
                                <th scope="col" class="hidden xl:table-cell">Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($movements as $movement)
                                @php $delta = (float) $movement->quantity_delta; @endphp
                                <tr>
                                    <td class="hidden whitespace-nowrap sm:table-cell">{{ $movement->occurred_at->format('Y-m-d H:i') }}</td>
                                    <td>
                                        <a href="{{ route('spares.show', $movement->spareItem) }}">{{ $movement->spareItem->code }}</a>
                                        <span class="mt-0.5 hidden text-xs text-[var(--ink-subtle)] sm:block">{{ $movement->spareItem->description }}</span>
                                        <span class="mt-0.5 block whitespace-nowrap text-xs text-[var(--ink-subtle)] sm:hidden">{{ $movement->occurred_at->format('Y-m-d H:i') }}</span>
                                        <span class="mt-1 flex flex-wrap items-center gap-1.5 lg:hidden">
                                            <x-ui.movement-type-badge :type="$movement->movement_type" />
                                            @if ($movement->workOrder)
                                                <span class="text-xs text-[var(--ink-subtle)]">{{ $movement->workOrder->reference }}</span>
                                            @endif
                                            <span class="text-xs text-[var(--ink-subtle)] md:hidden">{{ $movement->actor->name }}</span>
                                        </span>
                                        @if ($movement->reason)
                                            <span class="mt-1 block whitespace-pre-wrap break-words text-xs text-[var(--ink-subtle)] xl:hidden">{{ $movement->reason }}</span>
                                        @endif
                                    </td>
                                    <td class="hidden lg:table-cell"><x-ui.movement-type-badge :type="$movement->movement_type" /></td>
                                    <td class="whitespace-nowrap text-right font-medium text-[var(--ink)]">
                                        {{ $delta > 0 ? '+' : '' }}{{ number_format($delta, 2) }}
                                        <span class="mt-0.5 block text-xs font-normal text-[var(--ink-subtle)]">{{ $movement->spareItem->unit }}</span>
                                    </td>
                                    <td class="whitespace-nowrap text-right">
                                        {{ number_format((float) $movement->balance_after, 2) }}
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ $movement->spareItem->unit }}</span>
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $movement->workOrder?->reference ?? '—' }}</td>
                                    <td class="hidden md:table-cell">{{ $movement->actor->name }}</td>
                                    <td class="hidden max-w-xs xl:table-cell">
                                        @if ($movement->reason)
                                            <span class="block whitespace-pre-wrap break-words">{{ $movement->reason }}</span>
                                        @else
                                            <span class="text-[var(--ink-subtle)]">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($movements->hasPages())
                    <div class="border-t border-[var(--border)] px-4 py-3">
                        {{ $movements->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
