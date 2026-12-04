@extends('layouts.app')

@section('title', 'Work-order report')

@section('content')
    @php
        $hasFilters = collect(['state', 'assigned_to', 'asset_id', 'plan_id', 'date_from', 'date_to'])
            ->contains(fn (string $key): bool => request()->filled($key));
        $isTechnician = auth()->user()->isTechnician();
    @endphp

    <x-ui.page-header
        title="Work-order report"
        description="Recorded work-order lifecycle state, assignment and creation, submission and closure dates. No priority, target or performance metric is calculated."
        :breadcrumbs="['Reports' => route('reports.index'), 'Work orders' => null]"
    >
        <x-slot:actions>
            <x-ui.button :href="route('reports.work-orders.export', request()->query())" variant="secondary">Export CSV</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <form method="GET" action="{{ route('reports.work-orders') }}" class="app-card p-4">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="state" class="app-label">Lifecycle state</label>
                    <select id="state" name="state" class="app-input mt-1.5">
                        <option value="">All states</option>
                        @foreach (['open', 'in_progress', 'submitted', 'closed'] as $state)
                            <option value="{{ $state }}" @selected(($filters['state'] ?? '') === $state)>{{ ucfirst(str_replace('_', ' ', $state)) }}</option>
                        @endforeach
                    </select>
                </div>
                @if (! $isTechnician)
                    <div>
                        <label for="assigned_to" class="app-label">Assigned technician</label>
                        <select id="assigned_to" name="assigned_to" class="app-input mt-1.5">
                            <option value="">All technicians</option>
                            @foreach ($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected(($filters['assigned_to'] ?? '') === $technician->id)>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="asset_id" class="app-label">Asset</label>
                    <select id="asset_id" name="asset_id" class="app-input mt-1.5">
                        <option value="">All assets</option>
                        @foreach ($assets as $asset)
                            <option value="{{ $asset->id }}" @selected(($filters['asset_id'] ?? '') === $asset->id)>{{ $asset->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="plan_id" class="app-label">Maintenance plan</label>
                    <select id="plan_id" name="plan_id" class="app-input mt-1.5">
                        <option value="">All plans</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" @selected(($filters['plan_id'] ?? '') === $plan->id)>{{ $plan->code }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.input name="date_from" label="Created from" type="date" :value="$filters['date_from'] ?? ''" />
                <x-ui.input name="date_to" label="Created to" type="date" :value="$filters['date_to'] ?? ''" />
                <div class="flex items-end gap-2 md:col-span-2 xl:col-span-2">
                    <x-ui.button type="submit" variant="primary">Apply filters</x-ui.button>
                    <x-ui.button :href="route('reports.work-orders')" variant="secondary">Reset</x-ui.button>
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
                <p class="mt-3 text-xs text-[var(--ink-subtle)]">Technicians only see work orders assigned to them. The export uses the same scope.</p>
            @endif
            <p class="mt-3 text-xs text-[var(--ink-subtle)]">CSV export includes all authorised records matching these filters, not just this page.</p>
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="work-order-report-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="work-order-report-heading" class="text-sm font-semibold text-[var(--ink)]">Work-order register</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($workOrders->total() > 0)
                            Showing {{ $workOrders->firstItem() }}–{{ $workOrders->lastItem() }} of {{ $workOrders->total() }} {{ \Illuminate\Support\Str::plural('work order', $workOrders->total()) }}
                        @else
                            No matching work orders
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($workOrders->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No work orders match the selected filters." description="Try a broader state, asset or date range.">
                        <x-ui.button :href="route('reports.work-orders')" variant="secondary" size="sm">Reset filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No work orders are available." description="Work orders will appear here once they are created." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col" class="hidden md:table-cell">Plan / Asset</th>
                                <th scope="col" class="hidden lg:table-cell">Assigned to</th>
                                <th scope="col">State</th>
                                <th scope="col" class="hidden sm:table-cell">Created</th>
                                <th scope="col" class="hidden xl:table-cell">Submitted</th>
                                <th scope="col" class="hidden xl:table-cell">Closed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($workOrders as $workOrder)
                                <tr>
                                    <td>
                                        <a href="{{ route('work-orders.show', $workOrder) }}">{{ $workOrder->reference }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] md:hidden">{{ $workOrder->plan->code }} · {{ $workOrder->plan->asset->code }}</span>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] lg:hidden">{{ $workOrder->assignee?->name ?? 'Unassigned' }}</span>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] sm:hidden">Created {{ $workOrder->created_at->format('Y-m-d H:i') }}</span>
                                    </td>
                                    <td class="hidden md:table-cell">
                                        <a href="{{ route('plans.show', $workOrder->plan) }}">{{ $workOrder->plan->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ $workOrder->plan->asset->code }}</span>
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $workOrder->assignee?->name ?? '—' }}</td>
                                    <td><x-ui.work-order-state-badge :state="$workOrder->state" /></td>
                                    <td class="hidden whitespace-nowrap sm:table-cell">{{ $workOrder->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="hidden whitespace-nowrap xl:table-cell">{{ $workOrder->submitted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td class="hidden whitespace-nowrap xl:table-cell">{{ $workOrder->closed_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($workOrders->hasPages())
                    <div class="border-t border-[var(--border)] px-4 py-3">
                        {{ $workOrders->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
