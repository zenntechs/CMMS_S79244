@extends('layouts.app')

@section('title', 'Maintenance due report')

@section('content')
    @php
        $hasFilters = collect(['asset_id', 'subsystem', 'criticality', 'trigger_type', 'status', 'due_from', 'due_to'])
            ->contains(fn (string $key): bool => request()->filled($key));
    @endphp

    <x-ui.page-header
        title="Maintenance due report"
        description="Due status is calculated from the stored plan schedule and the latest meter reading using the existing DueStatusCalculator. Missing schedule or reading data is shown as not recorded."
        :breadcrumbs="['Reports' => route('reports.index'), 'Maintenance due' => null]"
    >
        <x-slot:actions>
            <x-ui.button :href="route('reports.maintenance.export', request()->query())" variant="secondary">Export CSV</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <form method="GET" action="{{ route('reports.maintenance') }}" class="app-card p-4">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="asset_id" class="app-label">Asset</label>
                    <select id="asset_id" name="asset_id" class="app-input mt-1.5">
                        <option value="">All assets</option>
                        @foreach (\App\Models\Asset::orderBy('code')->get() as $asset)
                            <option value="{{ $asset->id }}" @selected(($filters['asset_id'] ?? '') === $asset->id)>{{ $asset->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="subsystem" class="app-label">Subsystem</label>
                    <select id="subsystem" name="subsystem" class="app-input mt-1.5">
                        <option value="">All subsystems</option>
                        @foreach ($subsystems as $subsystem)
                            <option value="{{ $subsystem }}" @selected(($filters['subsystem'] ?? '') === $subsystem)>{{ $subsystem }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="criticality" class="app-label">Criticality</label>
                    <select id="criticality" name="criticality" class="app-input mt-1.5">
                        <option value="">All criticalities</option>
                        @foreach (['critical', 'high', 'medium', 'low'] as $criticality)
                            <option value="{{ $criticality }}" @selected(($filters['criticality'] ?? '') === $criticality)>{{ ucfirst($criticality) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="trigger_type" class="app-label">Trigger type</label>
                    <select id="trigger_type" name="trigger_type" class="app-input mt-1.5">
                        <option value="">All triggers</option>
                        @foreach (['calendar', 'hours', 'dual'] as $trigger)
                            <option value="{{ $trigger }}" @selected(($filters['trigger_type'] ?? '') === $trigger)>{{ ucfirst($trigger) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="app-label">Due status</label>
                    <select id="status" name="status" class="app-input mt-1.5">
                        <option value="">All statuses</option>
                        @foreach (['not_due', 'due', 'overdue', 'incomplete'] as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.input name="due_from" label="Due from" type="date" :value="$filters['due_from'] ?? ''" />
                <x-ui.input name="due_to" label="Due to" type="date" :value="$filters['due_to'] ?? ''" />
                <div class="flex items-end gap-2">
                    <x-ui.button type="submit" variant="primary">Apply filters</x-ui.button>
                    <x-ui.button :href="route('reports.maintenance')" variant="secondary">Reset</x-ui.button>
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

        <section class="app-card overflow-hidden" aria-labelledby="maintenance-report-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="maintenance-report-heading" class="text-sm font-semibold text-[var(--ink)]">Maintenance due register</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($rows->total() > 0)
                            Showing {{ $rows->firstItem() }}–{{ $rows->lastItem() }} of {{ $rows->total() }} {{ \Illuminate\Support\Str::plural('plan', $rows->total()) }}
                        @else
                            No matching maintenance plans
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($rows->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No maintenance plans match the selected filters." description="Try a broader asset, subsystem or status filter.">
                        <x-ui.button :href="route('reports.maintenance')" variant="secondary" size="sm">Reset filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No maintenance plans are available." description="Active maintenance plans will appear here once they are recorded." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Plan</th>
                                <th scope="col" class="hidden md:table-cell">Asset</th>
                                <th scope="col" class="hidden lg:table-cell">Trigger</th>
                                <th scope="col">Due status</th>
                                <th scope="col">Due date</th>
                                <th scope="col" class="hidden sm:table-cell">Hours due at</th>
                                <th scope="col" class="hidden 2xl:table-cell">Latest reading</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>
                                    <td>
                                        <a href="{{ route('plans.show', $row['plan']) }}">{{ $row['plan']->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] md:hidden">
                                            {{ $row['asset']->code }} · {{ $row['asset']->subsystem }}
                                        </span>
                                        <span class="mt-1 flex flex-wrap items-center gap-1.5 md:hidden">
                                            <x-ui.criticality-badge :criticality="$row['asset']->criticality" />
                                            <span class="text-xs text-[var(--ink-subtle)]">{{ $row['plan']->trigger_type->label() }}</span>
                                        </span>
                                    </td>
                                    <td class="hidden md:table-cell">
                                        <a href="{{ route('assets.show', $row['asset']) }}">{{ $row['asset']->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ $row['asset']->subsystem }}</span>
                                        <span class="mt-1 block"><x-ui.criticality-badge :criticality="$row['asset']->criticality" /></span>
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $row['plan']->trigger_type->label() }}</td>
                                    <td>
                                        <x-ui.due-state-badge :state="$row['status']->state" />
                                        <span class="mt-1 block text-xs text-[var(--ink-subtle)]">{{ $row['status']->trigger->label() }}</span>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        @if ($row['status']->dueDate)
                                            {{ $row['status']->dueDate->toDateString() }}
                                        @else
                                            <span class="text-[var(--ink-subtle)]">Not recorded</span>
                                        @endif
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] 2xl:hidden">
                                            @if ($row['plan']->asset->latestMeterReading?->reading_hours !== null)
                                                Reading {{ number_format((float) $row['plan']->asset->latestMeterReading->reading_hours, 2) }} h
                                            @else
                                                Reading not recorded
                                            @endif
                                        </span>
                                    </td>
                                    <td class="hidden whitespace-nowrap sm:table-cell">
                                        @if ($row['status']->hoursDueAt !== null)
                                            {{ number_format((float) $row['status']->hoursDueAt, 2) }} h
                                        @else
                                            <span class="text-[var(--ink-subtle)]">Not recorded</span>
                                        @endif
                                    </td>
                                    <td class="hidden whitespace-nowrap 2xl:table-cell">
                                        @if ($row['plan']->asset->latestMeterReading?->reading_hours !== null)
                                            {{ number_format((float) $row['plan']->asset->latestMeterReading->reading_hours, 2) }} h
                                            <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ $row['plan']->asset->latestMeterReading->reading_at?->format('Y-m-d H:i') }}</span>
                                        @else
                                            <span class="text-[var(--ink-subtle)]">Not recorded</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($rows->hasPages())
                    <div class="border-t border-[var(--border)] px-4 py-3">
                        {{ $rows->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
