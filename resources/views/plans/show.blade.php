@extends('layouts.app')

@section('title', $plan->code)

@section('content')
    @php
        $calendarRemaining = $dueStatus->remainingDays();
        $calendarProgress = null;
        if ($plan->usesCalendar() && $plan->interval_days !== null && $plan->interval_days > 0 && $dueStatus->dueDate !== null && $calendarRemaining !== null) {
            $calendarElapsed = $plan->interval_days - $calendarRemaining;
            $calendarProgress = max(0, min(100, round(($calendarElapsed / $plan->interval_days) * 100, 1)));
        }

        $hoursRemaining = $dueStatus->remainingHours();
        $hoursProgress = null;
        if ($plan->usesHours() && $plan->interval_hours !== null && (float) $plan->interval_hours > 0 && $plan->last_completion_hours !== null && $dueStatus->currentHours !== null) {
            $hoursElapsed = bcsub((string) $dueStatus->currentHours, (string) $plan->last_completion_hours, 2);
            $hoursProgress = max(0, min(100, round(((float) $hoursElapsed / (float) $plan->interval_hours) * 100, 1)));
        }

        $hoursBeyond = $hoursRemaining !== null && bccomp($hoursRemaining, '0', 2) < 0 ? bcsub('0', $hoursRemaining, 2) : null;
    @endphp

    <x-ui.page-header
        :title="$plan->code"
        :description="$plan->task_description"
    >
        <x-slot:actions>
            <x-ui.button :href="route('plans.index')" variant="secondary" size="sm">Back to plans</x-ui.button>
            @can('update', $plan)
                <x-ui.button :href="route('plans.edit', $plan)" variant="primary" size="sm">Edit plan</x-ui.button>
            @endcan
            @can('activate', $plan)
                <form method="POST" action="{{ $plan->is_active ? route('plans.deactivate', $plan) : route('plans.activate', $plan) }}">
                    @csrf
                    @if ($plan->is_active)
                        @method('DELETE')
                    @endif
                    <x-ui.button type="submit" :variant="$plan->is_active ? 'danger' : 'secondary'" size="sm">
                        {{ $plan->is_active ? 'Deactivate plan' : 'Activate plan' }}
                    </x-ui.button>
                </form>
            @endcan
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        @if ($plan->trigger_type === \App\Enums\PlanTrigger::Dual)
            <x-ui.alert tone="info">
                <span class="font-semibold text-[var(--ink)]">Dual-trigger rule.</span>
                This plan becomes due when either the calendar threshold or the running-hour threshold is reached.
            </x-ui.alert>
        @endif

        <section class="grid gap-4 lg:grid-cols-5 lg:items-start" aria-label="Plan status and particulars">
            <div class="app-card lg:col-span-3">
                <div class="app-card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-[var(--ink)]">Calculated maintenance status</h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">As of {{ $dueStatus->asOfDate->toDateString() }} · authoritative due-status calculation</p>
                    </div>
                    <x-ui.due-state-badge :state="$dueStatus->state" />
                </div>
                <div class="app-card-body space-y-5">
                    <p class="text-sm font-medium text-[var(--ink)]">{{ $dueStatus->state->label() }} (trigger: {{ $dueStatus->trigger->label() }})</p>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @if ($plan->usesCalendar())
                            <div class="rounded-xl border border-[var(--border)] bg-[var(--surface-muted)] p-4">
                                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Calendar trigger</p>
                                <p class="mt-2 text-sm font-medium text-[var(--ink)]">
                                    {{ $dueStatus->calendarState->label() }}@if ($dueStatus->dueDate) (due {{ $dueStatus->dueDate->toDateString() }})@endif
                                </p>
                                @if ($calendarProgress !== null)
                                    <x-ui.progress-bar class="mt-3" :value="$calendarProgress" :tone="$dueStatus->calendarState === \App\Enums\DueState::Overdue ? 'danger' : ($dueStatus->calendarState === \App\Enums\DueState::Due ? 'warning' : 'success')" :label="$calendarRemaining >= 0 ? $calendarRemaining.' days remaining' : abs($calendarRemaining).' days overdue'" />
                                @else
                                    <p class="mt-3 text-xs text-[var(--ink-subtle)]">Progress is unavailable until a completion date and calendar interval are recorded.</p>
                                @endif
                            </div>
                        @endif

                        @if ($plan->usesHours())
                            <div class="rounded-xl border border-[var(--border)] bg-[var(--surface-muted)] p-4">
                                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Running-hour trigger</p>
                                <p class="mt-2 text-sm font-medium text-[var(--ink)]">
                                    {{ $dueStatus->hoursState->label() }}@if ($dueStatus->hoursDueAt) (due at {{ $dueStatus->hoursDueAt }} h)@endif
                                </p>
                                @if ($hoursProgress !== null)
                                    <x-ui.progress-bar class="mt-3" :value="$hoursProgress" :tone="$dueStatus->hoursState === \App\Enums\DueState::Overdue ? 'danger' : ($dueStatus->hoursState === \App\Enums\DueState::Due ? 'warning' : 'success')" :label="$hoursBeyond !== null ? $hoursBeyond.' h beyond threshold' : ($hoursRemaining ?? '0.00').' h remaining'" />
                                    <p class="mt-2 text-xs text-[var(--ink-subtle)]">Current {{ $dueStatus->currentHours }} h · baseline {{ $plan->last_completion_hours }} h · interval {{ $plan->interval_hours }} h</p>
                                @else
                                    <p class="mt-3 text-xs text-[var(--ink-subtle)]">Progress is unavailable until a baseline, interval and current meter reading are recorded.</p>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($dueStatus->hasIncompleteCheck())
                        <div class="rounded-xl border border-[var(--warning)] bg-[var(--surface-muted)] p-4 text-sm text-[var(--ink-muted)]">
                            <p class="font-semibold text-[var(--warning)]">Incomplete maintenance check</p>
                            <ul class="mt-2 list-disc space-y-1 pl-5">
                                @if ($dueStatus->hoursCheckIncomplete)
                                    <li>Running-hour check is incomplete (missing meter reading or baseline).</li>
                                @endif
                                @if ($dueStatus->calendarState === \App\Enums\DueState::Incomplete)
                                    <li>Calendar check is incomplete (missing last-completion date or interval).</li>
                                @endif
                            </ul>
                        </div>
                    @endif

                    @if (! $plan->is_active)
                        <div class="rounded-xl border border-[var(--border)] bg-[var(--surface-muted)] p-4 text-sm text-[var(--ink-muted)]">
                            <p class="font-semibold text-[var(--ink)]">Plan is inactive</p>
                            <p class="mt-1">Plan is inactive; status shown for reference only.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="app-card lg:col-span-2">
                <div class="app-card-header">
                    <h2 class="text-sm font-semibold text-[var(--ink)]">Plan particulars</h2>
                    <x-ui.status-badge :tone="$plan->is_active ? 'success' : 'neutral'" :dot="true">{{ $plan->is_active ? 'Active' : 'Inactive' }}</x-ui.status-badge>
                </div>
                <dl class="divide-y divide-[var(--border)]">
                    <div class="px-6 py-3.5">
                        <dt class="app-label">Asset</dt>
                        <dd class="mt-1 text-sm font-semibold text-[var(--ink)]">
                            <a href="{{ route('assets.show', $plan->asset) }}" class="hover:text-[var(--primary)]">{{ $plan->asset->code }} — {{ $plan->asset->name }}</a>
                        </dd>
                        <dd class="mt-1"><x-ui.service-status-badge :status="$plan->asset->service_status" /></dd>
                    </div>
                    <div class="px-6 py-3.5">
                        <dt class="app-label">Trigger</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">{{ $plan->trigger_type->label() }}{{ $plan->trigger_type === \App\Enums\PlanTrigger::Dual ? ' — either trigger' : '' }}</dd>
                    </div>
                    <div class="px-6 py-3.5">
                        <dt class="app-label">Maintenance interval</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">
                            @if ($plan->usesCalendar())
                                {{ $plan->interval_days !== null ? $plan->interval_days.' days' : 'Calendar interval missing' }}
                            @endif
                            @if ($plan->usesCalendar() && $plan->usesHours())
                                <span class="text-[var(--ink-subtle)]">/</span>
                            @endif
                            @if ($plan->usesHours())
                                {{ $plan->interval_hours !== null ? number_format((float) $plan->interval_hours, 2).' hours' : 'Hour interval missing' }}
                            @endif
                        </dd>
                    </div>
                    <div class="px-6 py-3.5">
                        <dt class="app-label">Last approved baseline</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">
                            @if ($plan->usesCalendar())
                                Date {{ $plan->last_completion_date?->toDateString() ?? 'not recorded' }}
                            @endif
                            @if ($plan->usesHours())
                                <span class="block">Hours {{ $plan->last_completion_hours !== null ? number_format((float) $plan->last_completion_hours, 2) : 'not recorded' }}</span>
                            @endif
                        </dd>
                    </div>
                    <div class="px-6 py-3.5">
                        <dt class="app-label">Next maintenance threshold</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">
                            @if ($dueStatus->dueDate)
                                <span class="block">Date {{ $dueStatus->dueDate->toDateString() }}</span>
                            @endif
                            @if ($dueStatus->hoursDueAt !== null)
                                <span class="block">{{ $dueStatus->hoursDueAt }} h</span>
                            @endif
                            @if (! $dueStatus->dueDate && $dueStatus->hoursDueAt === null)
                                Not available
                            @endif
                        </dd>
                    </div>
                    <div class="px-6 py-3.5">
                        <dt class="app-label">Source label</dt>
                        <dd class="mt-1 text-sm text-[var(--ink)]">{{ $plan->source_label }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        @if ($plan->baselineHistory->isNotEmpty())
            <section class="app-card overflow-hidden" aria-labelledby="baseline-heading">
                <div class="app-card-header">
                    <h2 id="baseline-heading" class="text-sm font-semibold text-[var(--ink)]">Baseline history</h2>
                    <span class="text-xs text-[var(--ink-subtle)]">Approved changes to the last-completion baseline</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Changed at</th>
                                <th scope="col">Changed by</th>
                                <th scope="col">Previous</th>
                                <th scope="col">New</th>
                                <th scope="col">Work order</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($plan->baselineHistory->sortByDesc('changed_at') as $history)
                                <tr>
                                    <td class="whitespace-nowrap">{{ $history->changed_at->format('Y-m-d H:i') }}</td>
                                    <td>{{ $history->changedBy->name }}</td>
                                    <td>
                                        @if ($plan->usesCalendar())
                                            Date {{ $history->previous_date?->toDateString() ?? '—' }}
                                        @endif
                                        @if ($plan->usesHours())
                                            <span class="block">Hours {{ $history->previous_hours !== null ? number_format((float) $history->previous_hours, 2) : '—' }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($plan->usesCalendar())
                                            Date {{ $history->new_date?->toDateString() ?? '—' }}
                                        @endif
                                        @if ($plan->usesHours())
                                            <span class="block">Hours {{ $history->new_hours !== null ? number_format((float) $history->new_hours, 2) : '—' }}</span>
                                        @endif
                                    </td>
                                    <td><a href="{{ route('work-orders.show', $history->workOrder) }}">{{ $history->workOrder->reference }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        @if ($plan->workOrders->isNotEmpty())
            <section class="app-card overflow-hidden" aria-labelledby="plan-work-orders-heading">
                <div class="app-card-header">
                    <h2 id="plan-work-orders-heading" class="text-sm font-semibold text-[var(--ink)]">Related work orders</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col">Reference</th>
                                <th scope="col">State</th>
                                <th scope="col">Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($plan->workOrders->sortByDesc('created_at') as $workOrder)
                                <tr>
                                    <td><a href="{{ route('work-orders.show', $workOrder) }}">{{ $workOrder->reference }}</a></td>
                                    <td>{{ $workOrder->state->label() }}</td>
                                    <td>{{ $workOrder->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
