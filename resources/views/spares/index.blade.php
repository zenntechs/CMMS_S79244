@extends('layouts.app')

@section('title', 'Spare parts')

@section('content')
    @php
        $hasFilters = request()->filled('search') || request()->filled('status') || request()->filled('active');
    @endphp

    <x-ui.page-header
        title="Spare parts"
        description="Current stored inventory for the vessel. Balances change only through recorded stock movements."
    >
        <x-slot:actions>
            @can('create', App\Models\SpareItem::class)
                <x-ui.button :href="route('spares.create')" variant="primary">New spare item</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        @if ($lowStockCount > 0)
            <x-ui.alert tone="warning">
                <p class="font-medium text-[var(--ink)]">{{ $lowStockCount }} active {{ \Illuminate\Support\Str::plural('item', $lowStockCount) }} {{ $lowStockCount === 1 ? 'is' : 'are' }} below the reorder level.</p>
                <p class="mt-1">An item is below reorder only when its stored quantity is strictly less than its reorder level. Equality is not below reorder.</p>
            </x-ui.alert>
        @endif

        <form method="GET" action="{{ route('spares.index') }}" class="app-card p-4">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_13rem_13rem_auto] xl:items-end">
                <x-ui.input
                    name="search"
                    label="Search"
                    type="search"
                    :value="request('search')"
                    placeholder="Code, description or unit"
                />
                <div>
                    <label for="status" class="app-label">Stock status</label>
                    <select id="status" name="status" class="app-input mt-1.5">
                        <option value="">All stock statuses</option>
                        <option value="low" @selected(request('status') === 'low')>Below reorder</option>
                        <option value="ok" @selected(request('status') === 'ok')>At or above reorder</option>
                    </select>
                </div>
                <div>
                    <label for="active" class="app-label">Item state</label>
                    <select id="active" name="active" class="app-input mt-1.5">
                        <option value="">All items</option>
                        <option value="active" @selected(request('active') === 'active')>Active</option>
                        <option value="inactive" @selected(request('active') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                    @if ($hasFilters)
                        <x-ui.button :href="route('spares.index')" variant="secondary">Clear</x-ui.button>
                    @endif
                </div>
            </div>
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="spare-results-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="spare-results-heading" class="text-sm font-semibold text-[var(--ink)]">Inventory register</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($items->total() > 0)
                            Showing {{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }} {{ \Illuminate\Support\Str::plural('item', $items->total()) }}
                        @else
                            No matching items
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($items->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No spare items match the selected filters." description="Try a broader search or clear the stock-status and item-state filters.">
                        <x-ui.button :href="route('spares.index')" variant="secondary" size="sm">Clear filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No spare items found." description="Spare items registered for the vessel will appear here." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Code</th>
                                <th scope="col">Description</th>
                                <th scope="col" class="hidden sm:table-cell">Unit</th>
                                <th scope="col" class="hidden text-right sm:table-cell">On hand</th>
                                <th scope="col" class="hidden text-right sm:table-cell">Reorder level</th>
                                <th scope="col" class="hidden sm:table-cell">Status</th>
                                <th scope="col" class="hidden lg:table-cell">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('spares.show', $item) }}">{{ $item->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] sm:hidden">{{ $item->unit }}</span>
                                    </td>
                                    <td>
                                        {{ $item->description }}
                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs sm:hidden">
                                            <span class="font-medium text-[var(--ink)]">{{ number_format((float) $item->quantity_on_hand, 2) }} {{ $item->unit }} on hand</span>
                                            <span class="text-[var(--ink-subtle)]">Reorder {{ number_format((float) $item->reorder_level, 2) }} {{ $item->unit }}</span>
                                            @if (! $item->is_active)
                                                <x-ui.status-badge tone="neutral" :dot="true">Inactive</x-ui.status-badge>
                                            @else
                                                <x-ui.stock-status-badge :item="$item" />
                                            @endif
                                        </div>
                                    </td>
                                    <td class="hidden sm:table-cell">{{ $item->unit }}</td>
                                    <td class="hidden whitespace-nowrap text-right font-medium text-[var(--ink)] sm:table-cell">{{ number_format((float) $item->quantity_on_hand, 2) }}</td>
                                    <td class="hidden whitespace-nowrap text-right sm:table-cell">{{ number_format((float) $item->reorder_level, 2) }}</td>
                                    <td class="hidden sm:table-cell">
                                        @if (! $item->is_active)
                                            <x-ui.status-badge tone="neutral" :dot="true">Inactive</x-ui.status-badge>
                                        @else
                                            <x-ui.stock-status-badge :item="$item" />
                                        @endif
                                    </td>
                                    <td class="hidden lg:table-cell">
                                        <div class="flex flex-wrap gap-2">
                                            <a href="{{ route('spares.show', $item) }}" class="text-sm font-medium">View</a>
                                            @can('update', $item)
                                                <a href="{{ route('spares.edit', $item) }}" class="text-sm font-medium">Edit</a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($items->hasPages())
                    <div class="border-t border-[var(--border)] px-4 py-3">
                        {{ $items->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
