@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $maintenanceTotal = $maintenanceCounts['not_due'] + $maintenanceCounts['due'] + $maintenanceCounts['overdue'] + $maintenanceCounts['incomplete'];
        $workOrderTotal = $workOrderCounts['open'] + $workOrderCounts['in_progress'] + $workOrderCounts['submitted'] + $workOrderCounts['closed'];
        $maintenanceRows = [
            ['label' => 'Not due', 'count' => $maintenanceCounts['not_due'], 'tone' => 'success'],
            ['label' => 'Due', 'count' => $maintenanceCounts['due'], 'tone' => 'warning'],
            ['label' => 'Overdue', 'count' => $maintenanceCounts['overdue'], 'tone' => 'danger'],
            ['label' => 'Incomplete', 'count' => $maintenanceCounts['incomplete'], 'tone' => 'neutral'],
        ];
        $workOrderRows = [
            ['label' => 'Open', 'count' => $workOrderCounts['open'], 'tone' => 'info'],
            ['label' => 'In progress', 'count' => $workOrderCounts['in_progress'], 'tone' => 'primary'],
            ['label' => 'Submitted', 'count' => $workOrderCounts['submitted'], 'tone' => 'warning'],
            ['label' => 'Closed', 'count' => $workOrderCounts['closed'], 'tone' => 'success'],
        ];
        $toneColours = [
            'success' => 'var(--success)',
            'warning' => 'var(--warning)',
            'danger' => 'var(--danger)',
            'info' => 'var(--info)',
            'primary' => 'var(--primary)',
            'neutral' => 'var(--ink-subtle)',
        ];
    @endphp

    <x-ui.page-header
        title="Operational dashboard"
        description="Signed in as {{ $user->name }} · {{ $user->role->label() }}{{ $vessel ? ' · '.$vessel->name.' ('.$vessel->code.')' : '' }}"
    >
        <x-slot:actions>
            <span class="text-xs text-[var(--ink-subtle)]">Status as of {{ now()->format('Y-m-d H:i') }}</span>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-6">
        @if ($vessel)
            <div class="app-card flex flex-wrap items-center justify-between gap-4 p-5">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-12 w-12 flex-none items-center justify-center rounded-xl bg-[var(--primary-soft)] text-[var(--primary)]" aria-hidden="true">
                        <x-icon name="anchor" class="h-6 w-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Active vessel</p>
                        <p class="text-lg font-semibold text-[var(--ink)]">{{ $vessel->name }} <span class="text-[var(--ink-subtle)]">({{ $vessel->code }})</span></p>
                        <p class="mt-0.5 text-sm text-[var(--ink-muted)]">{{ $vessel->assets_count }} {{ \Illuminate\Support\Str::plural('asset', $vessel->assets_count) }} registered to this vessel</p>
                    </div>
                </div>
                <x-ui.button :href="route('vessel.show')" variant="secondary" size="sm">View vessel profile</x-ui.button>
            </div>
        @endif

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Operational totals">
            <x-ui.stat-card label="Assets" :value="$assetCount" :hint="$activeAssetCount.' in service · '.$withdrawnAssetCount.' withdrawn'" icon="asset" :href="route('assets.index')" />
            <x-ui.stat-card label="Active plans" :value="$planCount" :hint="$maintenanceCounts['overdue'].' overdue · '.$maintenanceCounts['due'].' due'" icon="plan" :href="route('plans.index')" />
            <x-ui.stat-card label="Active work orders" :value="$workOrderCounts['active']" :hint="$workOrderCounts['open'].' open · '.$workOrderCounts['in_progress'].' in progress · '.$workOrderCounts['submitted'].' submitted'" icon="work-orders" :href="route('work-orders.index')" />
            <x-ui.stat-card label="Spare items" :value="$spareItemCount" :hint="$spareItemCount.' active item types · '.$lowStockCount.' below reorder'" icon="spares" :href="route('spares.index')" />
        </section>

        <section class="grid gap-4 lg:grid-cols-2" aria-label="Status distributions">
            <div class="app-card">
                <div class="app-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--ink)]">Maintenance due status</h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Active plans across every trigger type</p>
                    </div>
                    <a href="{{ route('plans.index') }}" class="text-sm font-medium text-[var(--primary)] hover:underline">View plans</a>
                </div>
                <div class="app-card-body">
                    @if ($maintenanceTotal === 0)
                        <p class="text-sm text-[var(--ink-muted)]">No active maintenance plans.</p>
                    @else
                        <div class="flex h-2.5 overflow-hidden rounded-full bg-[var(--surface-muted)]" aria-hidden="true">
                            @foreach ($maintenanceRows as $row)
                                @if ($row['count'] > 0)
                                    <div style="width: {{ ($row['count'] / $maintenanceTotal) * 100 }}%; background-color: {{ $toneColours[$row['tone']] }}"></div>
                                @endif
                            @endforeach
                        </div>
                        <div class="mt-5 space-y-3">
                            @foreach ($maintenanceRows as $row)
                                @php $rowPercentage = $maintenanceTotal > 0 ? ($row['count'] / $maintenanceTotal) * 100 : 0; @endphp
                                <div>
                                    <div class="flex items-center justify-between gap-3 text-sm">
                                        <span class="flex items-center gap-2 text-[var(--ink-muted)]">
                                            <span class="h-2 w-2 flex-none rounded-full" style="background-color: {{ $toneColours[$row['tone']] }}" aria-hidden="true"></span>
                                            {{ $row['label'] }}
                                        </span>
                                        <span class="font-semibold text-[var(--ink)]">{{ $row['count'] }} <span class="text-xs font-normal text-[var(--ink-subtle)]">({{ number_format($rowPercentage, 0) }}%)</span></span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-[var(--surface-muted)]" aria-hidden="true">
                                        <div class="h-full rounded-full" style="width: {{ $rowPercentage }}%; background-color: {{ $toneColours[$row['tone']] }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <div class="app-card">
                <div class="app-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--ink)]">Work-order lifecycle</h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">{{ $user->isTechnician() ? 'Work orders assigned to you' : 'All work orders visible to your role' }}</p>
                    </div>
                    <a href="{{ route('work-orders.index') }}" class="text-sm font-medium text-[var(--primary)] hover:underline">View work orders</a>
                </div>
                <div class="app-card-body">
                    @if ($workOrderTotal === 0)
                        <p class="text-sm text-[var(--ink-muted)]">No work orders recorded.</p>
                    @else
                        <div class="flex h-2.5 overflow-hidden rounded-full bg-[var(--surface-muted)]" aria-hidden="true">
                            @foreach ($workOrderRows as $row)
                                @if ($row['count'] > 0)
                                    <div style="width: {{ ($row['count'] / $workOrderTotal) * 100 }}%; background-color: {{ $toneColours[$row['tone']] }}"></div>
                                @endif
                            @endforeach
                        </div>
                        <div class="mt-5 space-y-3">
                            @foreach ($workOrderRows as $row)
                                @php $rowPercentage = $workOrderTotal > 0 ? ($row['count'] / $workOrderTotal) * 100 : 0; @endphp
                                <div>
                                    <div class="flex items-center justify-between gap-3 text-sm">
                                        <span class="flex items-center gap-2 text-[var(--ink-muted)]">
                                            <span class="h-2 w-2 flex-none rounded-full" style="background-color: {{ $toneColours[$row['tone']] }}" aria-hidden="true"></span>
                                            {{ $row['label'] }}
                                        </span>
                                        <span class="font-semibold text-[var(--ink)]">{{ $row['count'] }} <span class="text-xs font-normal text-[var(--ink-subtle)]">({{ number_format($rowPercentage, 0) }}%)</span></span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-[var(--surface-muted)]" aria-hidden="true">
                                        <div class="h-full rounded-full" style="width: {{ $rowPercentage }}%; background-color: {{ $toneColours[$row['tone']] }}"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-2" aria-label="Operational attention">
            <div class="app-card">
                <div class="app-card-header">
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Maintenance requiring attention</h2>
                    <a href="{{ route('plans.index') }}" class="text-sm font-medium text-[var(--primary)] hover:underline">View plans</a>
                </div>
                @if ($attentionPlans->isEmpty())
                    <x-ui.empty-state title="No maintenance plans require attention." description="Due, overdue and incomplete plans will appear here." />
                @else
                    <div class="overflow-x-auto">
                        <table class="app-table">
                            <thead>
                                <tr>
                                    <th scope="col">Plan</th>
                                    <th scope="col">Asset</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Trigger</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($attentionPlans as $row)
                                    <tr>
                                        <td>
                                            <a href="{{ route('plans.show', $row['plan']) }}">{{ $row['plan']->code }}</a>
                                        </td>
                                        <td>{{ $row['plan']->asset->code }}</td>
                                        <td><x-ui.due-state-badge :state="$row['status']->state" /></td>
                                        <td>{{ $row['status']->trigger->label() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="app-card">
                <div class="app-card-header">
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Low-stock inventory</h2>
                    <a href="{{ route('spares.index', ['status' => 'low']) }}" class="text-sm font-medium text-[var(--primary)] hover:underline">View spares</a>
                </div>
                @if ($lowStockItems->isEmpty())
                    <x-ui.empty-state title="No active spare items are below reorder level." description="Items below their reorder level will appear here." />
                @else
                    <div class="overflow-x-auto">
                        <table class="app-table">
                            <thead>
                                <tr>
                                    <th scope="col">Item</th>
                                    <th scope="col" class="text-right">On hand</th>
                                    <th scope="col" class="text-right">Reorder</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lowStockItems as $item)
                                    <tr>
                                        <td>
                                            <a href="{{ route('spares.show', $item) }}">{{ $item->code }}</a>
                                            <span class="block text-xs text-[var(--ink-subtle)]">{{ $item->name }}</span>
                                        </td>
                                        <td class="text-right font-medium text-[var(--ink)]">{{ number_format((float) $item->quantity_on_hand, 2) }} {{ $item->unit }}</td>
                                        <td class="text-right">{{ number_format((float) $item->reorder_level, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>

        <section class="app-card" aria-labelledby="shortcuts-heading">
            <div class="app-card-header">
                <h2 id="shortcuts-heading" class="text-sm font-semibold text-[var(--ink)]">Operational shortcuts</h2>
                <p class="text-xs text-[var(--ink-subtle)]">Actions available to {{ $user->role->label() }}</p>
            </div>
            <div class="app-card-body flex flex-wrap gap-2">
                <x-ui.button :href="route('assets.index')" variant="secondary" size="sm">Assets</x-ui.button>
                <x-ui.button :href="route('plans.index')" variant="secondary" size="sm">Plans</x-ui.button>
                <x-ui.button :href="route('work-orders.index')" variant="secondary" size="sm">Work orders</x-ui.button>
                <x-ui.button :href="route('spares.index')" variant="secondary" size="sm">Spares</x-ui.button>
                @if ($user->isChiefEngineer())
                    <x-ui.button :href="route('work-orders.create')" variant="primary" size="sm">New work order</x-ui.button>
                    <x-ui.button :href="route('spares.create')" variant="primary" size="sm">New spare item</x-ui.button>
                @endif
                @if ($user->isTechnician())
                    <x-ui.button :href="route('work-orders.index')" variant="primary" size="sm">My work orders</x-ui.button>
                @endif
            </div>
        </section>
    </div>
@endsection
