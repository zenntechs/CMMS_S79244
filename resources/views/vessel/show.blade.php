@extends('layouts.app')

@section('title', 'Vessel')

@section('content')
    @php
        $assets = $vessel->assets;
        $inService = $assets->where('service_status', \App\Enums\ServiceStatus::InService)->count();
        $standby = $assets->where('service_status', \App\Enums\ServiceStatus::Standby)->count();
        $withdrawn = $assets->where('service_status', \App\Enums\ServiceStatus::Withdrawn)->count();
        $criticalAssets = $assets->where('criticality', \App\Enums\Criticality::Critical)->count();
        $systems = $assets->groupBy('subsystem')->sortKeys();
    @endphp

    <x-ui.page-header
        title="Vessel profile"
        description="Registered vessel particulars and the engineering assets assigned to this vessel."
    >
        <x-slot:actions>
            <x-ui.button :href="route('assets.index')" variant="secondary" size="sm">Asset registry</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-6">
        <section class="app-card overflow-hidden">
            <div class="flex flex-wrap items-center gap-5 bg-[var(--primary-soft)] px-6 py-6">
                <span class="flex h-14 w-14 flex-none items-center justify-center rounded-2xl bg-[var(--surface)] text-[var(--primary)] shadow-sm" aria-hidden="true">
                    <x-icon name="anchor" class="h-7 w-7" />
                </span>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.1em] text-[var(--primary)]">Vessel identity</p>
                    <h2 class="mt-1 text-2xl font-semibold tracking-tight text-[var(--ink)]">{{ $vessel->name }}</h2>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">Vessel code <span class="font-semibold text-[var(--ink)]">{{ $vessel->code }}</span> · {{ $vessel->assets_count }} registered {{ \Illuminate\Support\Str::plural('asset', $vessel->assets_count) }}</p>
                </div>
            </div>
            <div class="border-t border-[var(--border)] px-6 py-5">
                <p class="app-label">Description</p>
                <p class="mt-1 max-w-4xl text-sm text-[var(--ink-muted)]">{{ $vessel->description ?: 'No vessel description recorded.' }}</p>
            </div>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Vessel asset summary">
            <x-ui.stat-card label="Registered assets" :value="$vessel->assets_count" hint="Across {{ $systems->count() }} {{ \Illuminate\Support\Str::plural('subsystem', $systems->count()) }}" icon="asset" :href="route('assets.index')" />
            <x-ui.stat-card label="In service" :value="$inService" :hint="$standby.' standby · '.$withdrawn.' withdrawn'" icon="vessel" />
            <x-ui.stat-card label="Critical assets" :value="$criticalAssets" hint="Highest criticality rating" icon="plan" />
            <x-ui.stat-card label="Engineering systems" :value="$systems->count()" hint="Subsystems represented on board" icon="dashboard" />
        </section>

        <section class="grid gap-4 lg:grid-cols-5 lg:items-start" aria-label="Vessel particulars and systems">
            <div class="app-card lg:col-span-2">
                <div class="app-card-header">
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Technical particulars</h2>
                </div>
                <dl class="divide-y divide-[var(--border)]">
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Vessel code</dt>
                        <dd class="text-right text-sm font-semibold text-[var(--ink)]">{{ $vessel->code }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Vessel name</dt>
                        <dd class="text-right text-sm font-semibold text-[var(--ink)]">{{ $vessel->name }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Registered assets</dt>
                        <dd class="text-right text-sm font-semibold text-[var(--ink)]">{{ $vessel->assets_count }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Engineering systems</dt>
                        <dd class="text-right text-sm font-semibold text-[var(--ink)]">{{ $systems->count() }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Assets in service</dt>
                        <dd class="text-right text-sm font-semibold text-[var(--ink)]">{{ $inService }} of {{ $vessel->assets_count }}</dd>
                    </div>
                </dl>
            </div>

            <div class="app-card lg:col-span-3">
                <div class="app-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--ink)]">Engineering systems</h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Grouped by the recorded asset subsystem</p>
                    </div>
                </div>
                @if ($systems->isEmpty())
                    <x-ui.empty-state title="No engineering assets recorded." description="Assets added to this vessel will be grouped by subsystem here." />
                @else
                    <ul class="divide-y divide-[var(--border)]">
                        @foreach ($systems as $subsystem => $subsystemAssets)
                            @php
                                $systemCritical = $subsystemAssets->where('criticality', \App\Enums\Criticality::Critical)->count();
                                $systemInService = $subsystemAssets->where('service_status', \App\Enums\ServiceStatus::InService)->count();
                            @endphp
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3.5">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[var(--ink)]">{{ $subsystem ?: 'Unassigned subsystem' }}</p>
                                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">{{ $subsystemAssets->count() }} {{ \Illuminate\Support\Str::plural('asset', $subsystemAssets->count()) }} · {{ $systemInService }} in service</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($systemCritical > 0)
                                        <x-ui.status-badge tone="danger" :dot="true">{{ $systemCritical }} critical</x-ui.status-badge>
                                    @endif
                                    <x-ui.status-badge tone="neutral">{{ $subsystemAssets->count() }} total</x-ui.status-badge>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        <section class="app-card" aria-labelledby="vessel-assets-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="vessel-assets-heading" class="text-sm font-semibold text-[var(--ink)]">Associated assets</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Operational status and criticality recorded against each asset</p>
                </div>
                <x-ui.button :href="route('assets.index')" variant="secondary" size="sm">Open registry</x-ui.button>
            </div>
            @if ($assets->isEmpty())
                <x-ui.empty-state title="No assets are associated with this vessel." description="New assets will appear here once they are registered." />
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col" class="hidden md:table-cell">Code</th>
                                <th scope="col">Asset name</th>
                                <th scope="col" class="hidden lg:table-cell">Subsystem</th>
                                <th scope="col" class="hidden md:table-cell">Criticality</th>
                                <th scope="col" class="hidden md:table-cell">Service status</th>
                                <th scope="col" class="md:hidden">Status</th>
                                <th scope="col" class="hidden lg:table-cell">Hour meter</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assets->sortBy('code') as $asset)
                                <tr>
                                    <td class="hidden whitespace-nowrap md:table-cell"><a href="{{ route('assets.show', $asset) }}">{{ $asset->code }}</a></td>
                                    <td class="font-medium text-[var(--ink)]">
                                        <a href="{{ route('assets.show', $asset) }}" class="hover:text-[var(--primary)]">
                                            <span class="mb-0.5 block text-xs font-semibold uppercase tracking-wide text-[var(--ink-subtle)] md:hidden">{{ $asset->code }}</span>
                                            {{ $asset->name }}
                                        </a>
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $asset->subsystem }}</td>
                                    <td class="hidden md:table-cell"><x-ui.criticality-badge :criticality="$asset->criticality" /></td>
                                    <td class="hidden md:table-cell"><x-ui.service-status-badge :status="$asset->service_status" /></td>
                                    <td class="md:hidden">
                                        <div class="flex flex-wrap gap-1">
                                            <x-ui.criticality-badge :criticality="$asset->criticality" />
                                            <x-ui.service-status-badge :status="$asset->service_status" />
                                        </div>
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $asset->has_hour_meter ? 'Yes ('.$asset->meter_unit.')' : 'No' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
