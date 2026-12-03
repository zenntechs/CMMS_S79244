@extends('layouts.app')

@section('title', 'Work orders')

@section('content')
    @php
        $hasFilters = request()->filled('search') || request()->filled('state') || request()->filled('assigned_to');
    @endphp

    <x-ui.page-header
        title="Work orders"
        description="Each work order is one execution of a maintenance plan. At most one active work order may exist per plan."
    >
        <x-slot:actions>
            @can('create', App\Models\WorkOrder::class)
                <x-ui.button :href="route('work-orders.create')" variant="primary">New work order</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <form method="GET" action="{{ route('work-orders.index') }}" class="app-card p-4">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_13rem_15rem_auto] xl:items-end">
                <x-ui.input
                    name="search"
                    label="Search"
                    type="search"
                    :value="request('search')"
                    placeholder="Reference, plan code or task"
                />
                <div>
                    <label for="state" class="app-label">Lifecycle state</label>
                    <select id="state" name="state" class="app-input mt-1.5">
                        <option value="">All states</option>
                        @foreach (['open', 'in_progress', 'submitted', 'closed'] as $state)
                            <option value="{{ $state }}" @selected(request('state') === $state)>
                                {{ ucfirst(str_replace('_', ' ', $state)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assigned_to" class="app-label">Assigned technician</label>
                    <select id="assigned_to" name="assigned_to" class="app-input mt-1.5">
                        <option value="">All technicians</option>
                        @foreach ($technicians as $technician)
                            <option value="{{ $technician->id }}" @selected(request('assigned_to') === $technician->id)>{{ $technician->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                    @if ($hasFilters)
                        <x-ui.button :href="route('work-orders.index')" variant="secondary">Clear</x-ui.button>
                    @endif
                </div>
            </div>
            @if (auth()->user()->isTechnician())
                <p class="mt-3 text-xs text-[var(--ink-subtle)]">Technicians only see work orders assigned to them.</p>
            @endif
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="work-order-results-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="work-order-results-heading" class="text-sm font-semibold text-[var(--ink)]">Work-order register</h2>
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
                    <x-ui.empty-state title="No work orders match the selected filters." description="Try a broader reference search or clear the state and technician filters.">
                        <x-ui.button :href="route('work-orders.index')" variant="secondary" size="sm">Clear filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No work orders found." description="Work orders created against active maintenance plans will appear here." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col" class="hidden lg:table-cell">Plan</th>
                                <th scope="col" class="hidden lg:table-cell">Asset</th>
                                <th scope="col" class="hidden md:table-cell">Assigned to</th>
                                <th scope="col">State</th>
                                <th scope="col" class="hidden xl:table-cell">Created</th>
                                <th scope="col" class="hidden xl:table-cell">Key dates</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($workOrders as $workOrder)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('work-orders.show', $workOrder) }}">{{ $workOrder->reference }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] lg:hidden">
                                            {{ $workOrder->plan->code }} · {{ $workOrder->plan->asset->code }}
                                        </span>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] md:hidden">
                                            {{ $workOrder->assignee?->name ?? 'Unassigned' }}
                                        </span>
                                    </td>
                                    <td class="hidden lg:table-cell">
                                        <a href="{{ route('plans.show', $workOrder->plan) }}" class="block">{{ $workOrder->plan->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ \Illuminate\Support\Str::limit($workOrder->plan->task_description, 60) }}</span>
                                    </td>
                                    <td class="hidden lg:table-cell">
                                        <a href="{{ route('assets.show', $workOrder->plan->asset) }}">{{ $workOrder->plan->asset->code }}</a>
                                    </td>
                                    <td class="hidden md:table-cell">{{ $workOrder->assignee?->name ?? '—' }}</td>
                                    <td><x-ui.work-order-state-badge :state="$workOrder->state" /></td>
                                    <td class="hidden whitespace-nowrap xl:table-cell">{{ $workOrder->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="hidden whitespace-nowrap text-xs xl:table-cell">
                                        @if ($workOrder->started_at)
                                            <span class="block">Started {{ $workOrder->started_at->format('Y-m-d') }}</span>
                                        @endif
                                        @if ($workOrder->submitted_at)
                                            <span class="block">Submitted {{ $workOrder->submitted_at->format('Y-m-d') }}</span>
                                        @endif
                                        @if ($workOrder->closed_at)
                                            <span class="block">Closed {{ $workOrder->closed_at->format('Y-m-d') }}</span>
                                        @endif
                                        @if (! $workOrder->started_at && ! $workOrder->submitted_at && ! $workOrder->closed_at)
                                            —
                                        @endif
                                    </td>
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
