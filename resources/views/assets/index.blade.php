@extends('layouts.app')

@section('title', 'Assets')

@section('content')
    @php
        $hasFilters = request()->filled('search') || request()->filled('subsystem') || request()->filled('service_status');
    @endphp

    <x-ui.page-header
        title="Asset registry"
        description="Search and review vessel assets by subsystem, criticality and service status."
    >
        <x-slot:actions>
            @can('create', App\Models\Asset::class)
                <x-ui.button :href="route('assets.create')" variant="primary">New asset</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <form method="GET" action="{{ route('assets.index') }}" class="app-card p-4">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_14rem_14rem_auto] xl:items-end">
                <x-ui.input
                    name="search"
                    label="Search"
                    type="search"
                    :value="request('search')"
                    placeholder="Code, name or subsystem"
                />
                <div>
                    <label for="subsystem" class="app-label">Subsystem</label>
                    <select id="subsystem" name="subsystem" class="app-input mt-1.5">
                        <option value="">All subsystems</option>
                        @foreach ($subsystems as $subsystem)
                            <option value="{{ $subsystem }}" @selected(request('subsystem') === $subsystem)>{{ $subsystem }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="service_status" class="app-label">Service status</label>
                    <select id="service_status" name="service_status" class="app-input mt-1.5">
                        <option value="">All statuses</option>
                        <option value="in_service" @selected(request('service_status') === 'in_service')>In service</option>
                        <option value="standby" @selected(request('service_status') === 'standby')>Standby</option>
                        <option value="withdrawn" @selected(request('service_status') === 'withdrawn')>Withdrawn</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                    @if ($hasFilters)
                        <x-ui.button :href="route('assets.index')" variant="secondary">Clear</x-ui.button>
                    @endif
                </div>
            </div>
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="asset-results-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="asset-results-heading" class="text-sm font-semibold text-[var(--ink)]">Registered assets</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($assets->total() > 0)
                            Showing {{ $assets->firstItem() }}–{{ $assets->lastItem() }} of {{ $assets->total() }} {{ \Illuminate\Support\Str::plural('asset', $assets->total()) }}
                        @else
                            No matching assets
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($assets->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No assets match the selected filters." description="Try a broader search or clear the subsystem and service-status filters.">
                        <x-ui.button :href="route('assets.index')" variant="secondary" size="sm">Clear filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No assets found." description="Assets registered to the vessel will appear here." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col" class="hidden md:table-cell">Code</th>
                                <th scope="col">Asset</th>
                                <th scope="col" class="hidden lg:table-cell">Subsystem</th>
                                <th scope="col" class="hidden md:table-cell">Criticality</th>
                                <th scope="col" class="hidden md:table-cell">Service status</th>
                                <th scope="col" class="md:hidden">Status</th>
                                <th scope="col" class="hidden lg:table-cell">Hour meter</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assets as $asset)
                                <tr>
                                    <td class="hidden whitespace-nowrap md:table-cell"><a href="{{ route('assets.show', $asset) }}">{{ $asset->code }}</a></td>
                                    <td>
                                        <a href="{{ route('assets.show', $asset) }}" class="block font-medium text-[var(--ink)] hover:text-[var(--primary)]">
                                            <span class="mb-0.5 block text-xs font-semibold uppercase tracking-wide text-[var(--ink-subtle)] md:hidden">{{ $asset->code }}</span>
                                            {{ $asset->name }}
                                        </a>
                                        @if ($asset->location)
                                            <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ $asset->location }}</span>
                                        @endif
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $asset->subsystem ?: '—' }}</td>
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

                @if ($assets->hasPages())
                    <div class="border-t border-[var(--border)] px-4 py-3">
                        {{ $assets->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
