@extends('layouts.app')

@section('title', $asset->code)

@section('content')
    <x-ui.page-header
        :title="$asset->code.' · '.$asset->name"
        :description="$asset->vessel->name.' · '.$asset->subsystem.($asset->location ? ' · '.$asset->location : '')"
    >
        <x-slot:actions>
            <x-ui.button :href="route('assets.index')" variant="secondary" size="sm">Back to registry</x-ui.button>
            @can('update', $asset)
                <x-ui.button :href="route('assets.edit', $asset)" variant="primary" size="sm">Edit asset</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <section class="app-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.criticality-badge :criticality="$asset->criticality" />
                    <x-ui.service-status-badge :status="$asset->service_status" />
                    <x-ui.status-badge :tone="$asset->has_hour_meter ? 'info' : 'neutral'">
                        {{ $asset->has_hour_meter ? 'Hour meter · '.$asset->meter_unit : 'No hour meter' }}
                    </x-ui.status-badge>
                </div>
                <p class="text-xs text-[var(--ink-subtle)]">Vessel asset record</p>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-5 lg:items-start" aria-label="Asset particulars">
            <div class="app-card lg:col-span-3">
                <div class="app-card-header">
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Asset particulars</h2>
                </div>
                <dl class="grid gap-x-6 gap-y-4 px-6 py-5 sm:grid-cols-2">
                    <div>
                        <dt class="app-label">Asset code</dt>
                        <dd class="mt-1 text-sm font-semibold text-[var(--ink)]">{{ $asset->code }}</dd>
                    </div>
                    <div>
                        <dt class="app-label">Asset name</dt>
                        <dd class="mt-1 text-sm font-semibold text-[var(--ink)]">{{ $asset->name }}</dd>
                    </div>
                    <div>
                        <dt class="app-label">Vessel</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">{{ $asset->vessel->name }} ({{ $asset->vessel->code }})</dd>
                    </div>
                    <div>
                        <dt class="app-label">Subsystem</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">{{ $asset->subsystem ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="app-label">Location</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">{{ $asset->location ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="app-label">Criticality</dt>
                        <dd class="mt-1"><x-ui.criticality-badge :criticality="$asset->criticality" /></dd>
                    </div>
                    <div>
                        <dt class="app-label">Service status</dt>
                        <dd class="mt-1"><x-ui.service-status-badge :status="$asset->service_status" /></dd>
                    </div>
                    <div>
                        <dt class="app-label">Running-hour meter</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">{{ $asset->has_hour_meter ? 'Installed · '.$asset->meter_unit : 'Not installed' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="app-card lg:col-span-2">
                <div class="app-card-header">
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Meter snapshot</h2>
                    @if ($asset->has_hour_meter)
                        <a href="{{ route('assets.readings.index', $asset) }}" class="text-sm font-medium text-[var(--primary)] hover:underline">Full history</a>
                    @endif
                </div>
                <dl class="divide-y divide-[var(--border)]">
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Current hours</dt>
                        <dd class="text-right text-sm font-semibold text-[var(--ink)]">{{ $asset->latestMeterReading ? number_format((float) $asset->latestMeterReading->reading_hours, 2) : '—' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Last accepted reading</dt>
                        <dd class="text-right text-sm text-[var(--ink)]">{{ $asset->latestMeterReading?->localReadingAt()->toDateTimeString() ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Recent readings</dt>
                        <dd class="text-right text-sm text-[var(--ink)]">{{ $recentReadings->count() }} shown below</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4 px-6 py-3.5">
                        <dt class="text-sm text-[var(--ink-subtle)]">Maintenance plans</dt>
                        <dd class="text-right text-sm text-[var(--ink)]">{{ $asset->maintenancePlans->count() }} {{ \Illuminate\Support\Str::plural('plan', $asset->maintenancePlans->count()) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        @if ($asset->has_hour_meter)
            <section class="app-card" aria-labelledby="asset-meter-heading">
                <div class="app-card-header">
                    <div>
                        <h2 id="asset-meter-heading" class="text-sm font-semibold text-[var(--ink)]">Running-hour readings</h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Cumulative readings; values cannot decrease under the existing rules.</p>
                    </div>
                    <a href="{{ route('assets.readings.index', $asset) }}" class="text-sm font-medium text-[var(--primary)] hover:underline">Open meter readings</a>
                </div>

                @if ($recentReadings->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="app-table">
                            <thead>
                                <tr>
                                    <th scope="col">Reading at</th>
                                    <th scope="col">Running hours</th>
                                    <th scope="col" class="hidden md:table-cell">Recorded by</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentReadings as $reading)
                                    <tr>
                                        <td>
                                            <span class="whitespace-nowrap">{{ $reading->localReadingAt()->toDateTimeString() }}</span>
                                            <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] md:hidden">{{ $reading->recordedBy?->name ?? '—' }}</span>
                                        </td>
                                        <td class="font-medium text-[var(--ink)]">{{ number_format((float) $reading->reading_hours, 2) }}</td>
                                        <td class="hidden md:table-cell">{{ $reading->recordedBy?->name ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <x-ui.empty-state title="No meter readings recorded yet." description="Accepted running-hour readings will appear here with their timestamp and recorded-by information." />
                @endif

                @can('recordReading', $asset)
                    <div class="border-t border-[var(--border)] bg-[var(--surface-muted)] px-6 py-5">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Record a reading</h3>
                        <p class="mt-1 text-xs text-[var(--ink-subtle)]">Enter the current cumulative running hours. The next value must be equal to or greater than the latest accepted reading.</p>
                        <div class="mt-4">
                            @include('readings._form')
                        </div>
                    </div>
                @endcan
            </section>
        @endif

        <section class="app-card" aria-labelledby="asset-plans-heading">
            <div class="app-card-header">
                <h2 id="asset-plans-heading" class="text-sm font-semibold text-[var(--ink)]">Maintenance plans</h2>
                <a href="{{ route('plans.index') }}" class="text-sm font-medium text-[var(--primary)] hover:underline">View all plans</a>
            </div>
            @if ($asset->maintenancePlans->isEmpty())
                <x-ui.empty-state title="No maintenance plans are linked to this asset." description="Plans created for this asset will appear here." />
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Plan</th>
                                <th scope="col" class="hidden sm:table-cell">Task</th>
                                <th scope="col">Trigger</th>
                                <th scope="col" class="hidden md:table-cell">Interval</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($asset->maintenancePlans->sortBy('code') as $plan)
                                <tr>
                                    <td><a href="{{ route('plans.show', $plan) }}">{{ $plan->code }}</a></td>
                                    <td class="hidden max-w-md sm:table-cell">{{ $plan->task_description }}</td>
                                    <td>
                                        {{ $plan->trigger_type->label() }}
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] md:hidden">
                                            @if ($plan->usesCalendar() && $plan->interval_days)
                                                {{ $plan->interval_days }} d
                                            @endif
                                            @if ($plan->usesCalendar() && $plan->usesHours() && $plan->interval_days && $plan->interval_hours)
                                                or
                                            @endif
                                            @if ($plan->usesHours() && $plan->interval_hours !== null)
                                                {{ number_format((float) $plan->interval_hours, 2) }} h
                                            @endif
                                        </span>
                                    </td>
                                    <td class="hidden whitespace-nowrap md:table-cell">
                                        @if ($plan->usesCalendar() && $plan->interval_days)
                                            {{ $plan->interval_days }} d
                                        @endif
                                        @if ($plan->usesCalendar() && $plan->usesHours() && $plan->interval_days && $plan->interval_hours)
                                            <span class="text-[var(--ink-subtle)]">or</span>
                                        @endif
                                        @if ($plan->usesHours() && $plan->interval_hours !== null)
                                            {{ number_format((float) $plan->interval_hours, 2) }} h
                                        @endif
                                        @if ((! $plan->usesCalendar() || ! $plan->interval_days) && (! $plan->usesHours() || $plan->interval_hours === null))
                                            —
                                        @endif
                                    </td>
                                    <td>
                                        <x-ui.status-badge :tone="$plan->is_active ? 'success' : 'neutral'" :dot="true">{{ $plan->is_active ? 'Active' : 'Inactive' }}</x-ui.status-badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="app-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Work orders</h2>
                    <p class="mt-0.5 text-sm text-[var(--ink-muted)]">Maintenance work recorded against this asset.</p>
                </div>
                <x-ui.button :href="route('work-orders.index', ['asset_id' => $asset->id])" variant="secondary" size="sm">View work orders</x-ui.button>
            </div>
        </section>
    </div>
@endsection
