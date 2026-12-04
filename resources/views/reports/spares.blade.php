@extends('layouts.app')

@section('title', 'Spare-parts inventory report')

@section('content')
    @php
        $hasFilters = collect(['search', 'status', 'active'])
            ->contains(fn (string $key): bool => request()->filled($key));
    @endphp

    <x-ui.page-header
        title="Spare-parts inventory report"
        description="Stored on-hand quantities are authoritative. Stock status uses the strict rule quantity on hand below reorder level; equality is not below reorder."
        :breadcrumbs="['Reports' => route('reports.index'), 'Spare inventory' => null]"
    >
        <x-slot:actions>
            <x-ui.button :href="route('reports.spares.export', request()->query())" variant="secondary">Export CSV</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <form method="GET" action="{{ route('reports.spares') }}" class="app-card p-4">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_13rem_13rem_auto] xl:items-end">
                <x-ui.input name="search" label="Search" type="search" :value="$filters['search'] ?? ''" placeholder="Code, description or unit" />
                <div>
                    <label for="status" class="app-label">Stock status</label>
                    <select id="status" name="status" class="app-input mt-1.5">
                        <option value="">All stock statuses</option>
                        <option value="low" @selected(($filters['status'] ?? '') === 'low')>Below reorder</option>
                        <option value="ok" @selected(($filters['status'] ?? '') === 'ok')>OK</option>
                    </select>
                </div>
                <div>
                    <label for="active" class="app-label">Item state</label>
                    <select id="active" name="active" class="app-input mt-1.5">
                        <option value="">All items</option>
                        <option value="active" @selected(($filters['active'] ?? '') === 'active')>Active</option>
                        <option value="inactive" @selected(($filters['active'] ?? '') === 'inactive')>Inactive</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary">Apply filters</x-ui.button>
                    <x-ui.button :href="route('reports.spares')" variant="secondary">Reset</x-ui.button>
                </div>
            </div>
            @if ($errors->any())
                <div class="mt-3 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p class="app-error">{{ $error }}</p>
                    @endforeach
                </div>
            @endif
            <p class="mt-3 text-xs text-[var(--ink-subtle)]">CSV export includes all authorised records matching these filters, not just this page.</p>
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="spares-report-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="spares-report-heading" class="text-sm font-semibold text-[var(--ink)]">Inventory register</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($items->total() > 0)
                            Showing {{ $items->firstItem() }}–{{ $items->lastItem() }} of {{ $items->total() }} {{ \Illuminate\Support\Str::plural('item', $items->total()) }}
                        @else
                            No matching spare items
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($items->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No spare items match the selected filters." description="Try a broader search term or clear the stock status and item state filters.">
                        <x-ui.button :href="route('reports.spares')" variant="secondary" size="sm">Reset filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No spare items are available." description="Spare items will appear here once they are recorded." />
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
                                <th scope="col" class="hidden lg:table-cell">Item state</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('spares.show', $item) }}">{{ $item->code }}</a>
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
                                    <td class="hidden lg:table-cell">{{ $item->is_active ? 'Active' : 'Inactive' }}</td>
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
