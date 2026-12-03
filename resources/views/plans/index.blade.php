@extends('layouts.app')

@section('title', 'Maintenance plans')

@section('content')
    @php
        $hasFilters = request()->filled('trigger_type') || request()->filled('is_active');
    @endphp

    <x-ui.page-header
        title="Maintenance plans"
        description="Calendar, running-hour and dual-trigger plans. Dual plans become due when either applicable threshold is reached."
    >
        <x-slot:actions>
            @can('create', App\Models\MaintenancePlan::class)
                <x-ui.button :href="route('plans.create')" variant="primary">New plan</x-ui.button>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <form method="GET" action="{{ route('plans.index') }}" class="app-card p-4">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[14rem_14rem_auto] xl:items-end">
                <div>
                    <label for="trigger_type" class="app-label">Trigger type</label>
                    <select id="trigger_type" name="trigger_type" class="app-input mt-1.5">
                        <option value="">All triggers</option>
                        <option value="calendar" @selected(request('trigger_type') === 'calendar')>Calendar</option>
                        <option value="hours" @selected(request('trigger_type') === 'hours')>Running hours</option>
                        <option value="dual" @selected(request('trigger_type') === 'dual')>Dual (OR)</option>
                    </select>
                </div>
                <div>
                    <label for="is_active" class="app-label">Activation</label>
                    <select id="is_active" name="is_active" class="app-input mt-1.5">
                        <option value="">All plans</option>
                        <option value="1" @selected(request('is_active') === '1')>Active</option>
                        <option value="0" @selected(request('is_active') === '0')>Inactive</option>
                    </select>
                </div>
                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary">Filter</x-ui.button>
                    @if ($hasFilters)
                        <x-ui.button :href="route('plans.index')" variant="secondary">Clear</x-ui.button>
                    @endif
                </div>
            </div>
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="plan-results-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="plan-results-heading" class="text-sm font-semibold text-[var(--ink)]">Plan register</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($plans->total() > 0)
                            Showing {{ $plans->firstItem() }}–{{ $plans->lastItem() }} of {{ $plans->total() }} {{ \Illuminate\Support\Str::plural('plan', $plans->total()) }}
                        @else
                            No matching plans
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($plans->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No maintenance plans match the selected filters." description="Try a different trigger type or activation state.">
                        <x-ui.button :href="route('plans.index')" variant="secondary" size="sm">Clear filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No maintenance plans found." description="Created plans will appear here with their trigger, interval and calculated due status." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Plan</th>
                                <th scope="col" class="hidden lg:table-cell">Asset</th>
                                <th scope="col">Trigger</th>
                                <th scope="col" class="hidden xl:table-cell">Interval</th>
                                <th scope="col" class="hidden lg:table-cell">Next threshold</th>
                                <th scope="col">Due status</th>
                                <th scope="col" class="hidden sm:table-cell">Activation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($plans as $plan)
                                @php $status = $dueStatuses[$plan->id]; @endphp
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <a href="{{ route('plans.show', $plan) }}">{{ $plan->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] lg:hidden">{{ $plan->asset->code }}</span>
                                        @if (! $plan->is_active)
                                            <span class="mt-1 block sm:hidden"><x-ui.status-badge tone="neutral">Inactive</x-ui.status-badge></span>
                                        @endif
                                    </td>
                                    <td class="hidden lg:table-cell">
                                        <a href="{{ route('assets.show', $plan->asset) }}" class="block font-medium text-[var(--ink)] hover:text-[var(--primary)]">{{ $plan->asset->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ $plan->asset->name }}</span>
                                    </td>
                                    <td class="whitespace-nowrap">
                                        {{ $plan->trigger_type->label() }}
                                        @if ($plan->trigger_type === \App\Enums\PlanTrigger::Dual)
                                            <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">Either trigger</span>
                                        @endif
                                    </td>
                                    <td class="hidden whitespace-nowrap xl:table-cell">
                                        @if ($plan->usesCalendar() && $plan->interval_days)
                                            {{ $plan->interval_days }} d
                                        @endif
                                        @if ($plan->usesCalendar() && $plan->usesHours() && $plan->interval_days && $plan->interval_hours !== null)
                                            <span class="text-[var(--ink-subtle)]">or</span>
                                        @endif
                                        @if ($plan->usesHours() && $plan->interval_hours !== null)
                                            {{ number_format((float) $plan->interval_hours, 2) }} h
                                        @endif
                                        @if ((! $plan->usesCalendar() || ! $plan->interval_days) && (! $plan->usesHours() || $plan->interval_hours === null))
                                            —
                                        @endif
                                    </td>
                                    <td class="hidden whitespace-nowrap lg:table-cell">
                                        @if ($status->dueDate)
                                            <span class="block">Date {{ $status->dueDate->toDateString() }}</span>
                                        @endif
                                        @if ($status->hoursDueAt !== null)
                                            <span class="block">{{ $status->hoursDueAt }} h</span>
                                        @endif
                                        @if (! $status->dueDate && $status->hoursDueAt === null)
                                            —
                                        @endif
                                    </td>
                                    <td><x-ui.due-state-badge :state="$status->state" /></td>
                                    <td class="hidden sm:table-cell">
                                        <x-ui.status-badge :tone="$plan->is_active ? 'success' : 'neutral'" :dot="true">{{ $plan->is_active ? 'Active' : 'Inactive' }}</x-ui.status-badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($plans->hasPages())
                    <div class="border-t border-[var(--border)] px-4 py-3">
                        {{ $plans->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
