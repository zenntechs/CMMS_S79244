@extends('layouts.app')

@section('title', $workOrder->reference)

@section('content')
    @php
        use App\Enums\WorkOrderEventType;
        use App\Enums\WorkOrderState;

        $wasReturned = $workOrder->state === WorkOrderState::InProgress
            && $workOrder->events->contains(fn ($event) => $event->event_type === WorkOrderEventType::Returned);
    @endphp

    <x-ui.page-header
        :title="$workOrder->reference"
        :description="$workOrder->plan->task_description"
        :breadcrumbs="['Work orders' => route('work-orders.index'), $workOrder->reference => null]"
    >
        <x-slot:actions>
            <x-ui.work-order-state-badge :state="$workOrder->state" />
        </x-slot:actions>
    </x-ui.page-header>

    @if ($errors->any())
        <div class="mb-5">
            <x-ui.alert tone="danger">
                <p class="font-medium">The action could not be completed.</p>
                <ul class="mt-1 list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        </div>
    @endif

    <div class="space-y-5">
        <x-ui.work-order-lifecycle :state="$workOrder->state" :returned="$wasReturned" />

        <div class="grid gap-5 lg:grid-cols-2">
            <x-ui.card>
                <h2 class="text-sm font-semibold text-[var(--ink)]">Plan &amp; asset</h2>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[var(--ink-subtle)]">Maintenance plan</dt>
                        <dd class="text-right"><a href="{{ route('plans.show', $workOrder->plan) }}" class="font-medium">{{ $workOrder->plan->code }}</a></dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[var(--ink-subtle)]">Asset</dt>
                        <dd class="text-right"><a href="{{ route('assets.show', $workOrder->plan->asset) }}" class="font-medium">{{ $workOrder->plan->asset->code }}</a></dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[var(--ink-subtle)]">Asset name</dt>
                        <dd class="text-right">{{ $workOrder->plan->asset->name }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[var(--ink-subtle)]">Trigger</dt>
                        <dd class="text-right">{{ $workOrder->plan->trigger_type->label() }}</dd>
                    </div>
                </dl>
                <div class="mt-4 border-t border-[var(--border)] pt-4">
                    <h3 class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Maintenance instructions</h3>
                    <p class="mt-2 whitespace-pre-line text-sm text-[var(--ink-muted)]">{{ $workOrder->plan->task_description }}</p>
                </div>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-sm font-semibold text-[var(--ink)]">Assignment &amp; dates</h2>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[var(--ink-subtle)]">Assigned to</dt>
                        <dd class="text-right font-medium">{{ $workOrder->assignee?->name ?? '—' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[var(--ink-subtle)]">Created by</dt>
                        <dd class="text-right">{{ $workOrder->createdBy->name }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-[var(--ink-subtle)]">Created</dt>
                        <dd class="text-right">{{ $workOrder->created_at->format('Y-m-d H:i') }}</dd>
                    </div>
                    @if ($workOrder->started_at)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-[var(--ink-subtle)]">Started</dt>
                            <dd class="text-right">{{ $workOrder->started_at->format('Y-m-d H:i') }}</dd>
                        </div>
                    @endif
                    @if ($workOrder->submitted_at)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-[var(--ink-subtle)]">Submitted</dt>
                            <dd class="text-right">{{ $workOrder->submitted_at->format('Y-m-d H:i') }}</dd>
                        </div>
                    @endif
                    @if ($workOrder->closed_at)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-[var(--ink-subtle)]">Closed</dt>
                            <dd class="text-right">{{ $workOrder->closed_at->format('Y-m-d H:i') }}</dd>
                        </div>
                    @endif
                    @if ($workOrder->approvedBy)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-[var(--ink-subtle)]">Approved by</dt>
                            <dd class="text-right">{{ $workOrder->approvedBy->name }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>
        </div>

        @if ($workOrder->actual_completion_date || $workOrder->actual_completion_hours !== null || $workOrder->completion_notes)
            <x-ui.card>
                <h2 class="text-sm font-semibold text-[var(--ink)]">Completion information</h2>
                <dl class="mt-3 grid gap-2.5 text-sm sm:grid-cols-2">
                    @if ($workOrder->actual_completion_date)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-[var(--ink-subtle)]">Actual completion date</dt>
                            <dd class="text-right font-medium">{{ $workOrder->actual_completion_date->format('Y-m-d') }}</dd>
                        </div>
                    @endif
                    @if ($workOrder->actual_completion_hours !== null)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-[var(--ink-subtle)]">Actual completion hours</dt>
                            <dd class="text-right font-medium">{{ number_format((float) $workOrder->actual_completion_hours, 2) }} h</dd>
                        </div>
                    @endif
                    @if ($workOrder->evidence_ref)
                        <div class="flex items-start justify-between gap-4">
                            <dt class="text-[var(--ink-subtle)]">Evidence reference</dt>
                            <dd class="text-right">{{ $workOrder->evidence_ref }}</dd>
                        </div>
                    @endif
                    @if ($workOrder->completion_notes)
                        <div class="sm:col-span-2">
                            <dt class="text-[var(--ink-subtle)]">Work performed</dt>
                            <dd class="mt-1 whitespace-pre-line text-[var(--ink)]">{{ $workOrder->completion_notes }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>
        @endif

        <x-ui.card>
            <h2 class="text-sm font-semibold text-[var(--ink)]">Current state &amp; next action</h2>

            @if ($workOrder->state === WorkOrderState::Open)
                <p class="mt-2 text-sm text-[var(--ink-muted)]">
                    This work order is open and has not been started. Opening it does not record any maintenance completion.
                </p>
                @can('start', $workOrder)
                    <form method="POST" action="{{ route('work-orders.start', $workOrder) }}" class="mt-4">
                        @csrf
                        <p class="mb-3 text-sm text-[var(--ink-muted)]">Start the job when work actually begins.</p>
                        <x-ui.button type="submit" variant="primary">Start work</x-ui.button>
                    </form>
                @else
                    <p class="mt-3 text-sm text-[var(--ink-muted)]">Only the assigned technician or the Chief Engineer can start this work order.</p>
                @endcan
            @elseif ($workOrder->state === WorkOrderState::InProgress)
                @can('submit', $workOrder)
                    <p class="mt-2 text-sm text-[var(--ink-muted)]">
                        Record the actual completion details. Submitting sends the work for review; it does not close the work order or advance the maintenance baseline.
                    </p>
                    <form method="POST" action="{{ route('work-orders.submit', $workOrder) }}" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <div>
                            <label for="actual_completion_date" class="app-label">Actual completion date <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                            <input type="date" name="actual_completion_date" id="actual_completion_date" value="{{ old('actual_completion_date', $workOrder->actual_completion_date?->format('Y-m-d')) }}" required class="app-input mt-1.5" aria-describedby="actual_completion_date-hint">
                            <p id="actual_completion_date-hint" class="app-help">The date the maintenance work was actually completed. Approval advances the baseline using this date, not the approval timestamp.</p>
                        </div>
                        @if ($workOrder->plan->usesHours())
                            <div>
                                <label for="actual_completion_hours" class="app-label">Actual completion running hours <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                                <input type="number" step="0.01" min="0" name="actual_completion_hours" id="actual_completion_hours" value="{{ old('actual_completion_hours', $workOrder->actual_completion_hours !== null ? number_format((float) $workOrder->actual_completion_hours, 2, '.', '') : '') }}" required class="app-input mt-1.5" aria-describedby="actual_completion_hours-hint">
                                <p id="actual_completion_hours-hint" class="app-help">Asset meter reading at completion, in running hours.</p>
                            </div>
                        @endif
                        <div class="sm:col-span-2">
                            <label for="completion_notes" class="app-label">Work performed / completion notes <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                            <textarea name="completion_notes" id="completion_notes" rows="3" required class="app-input mt-1.5" aria-describedby="completion_notes-hint">{{ old('completion_notes', $workOrder->completion_notes) }}</textarea>
                            <p id="completion_notes-hint" class="app-help">Describe the work completed. Minimum 10 characters.</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="evidence_ref" class="app-label">Evidence reference (optional)</label>
                            <input type="text" name="evidence_ref" id="evidence_ref" value="{{ old('evidence_ref', $workOrder->evidence_ref) }}" class="app-input mt-1.5">
                        </div>
                        <div class="sm:col-span-2 border-t border-[var(--border)] pt-4">
                            <x-ui.button type="submit" variant="primary">Submit for approval</x-ui.button>
                        </div>
                    </form>
                @else
                    <p class="mt-3 text-sm text-[var(--ink-muted)]">Only the assigned technician or the Chief Engineer can submit this work order for approval.</p>
                @endcan
            @elseif ($workOrder->state === WorkOrderState::Submitted)
                @can('returnToTechnician', $workOrder)
                    <p class="mt-2 text-sm text-[var(--ink-muted)]">
                        Review the completion information. Approving closes the work order; returning sends it back to the technician for correction.
                    </p>

                    @can('close', $workOrder)
                        <div class="mt-4 rounded-lg border border-[var(--border)] bg-[var(--surface-muted)] p-4">
                            <h3 class="text-sm font-semibold text-[var(--ink)]">Approve and close</h3>
                            <p class="mt-1 text-sm text-[var(--ink-muted)]">Approving closes the work order and advances the maintenance plan baseline using the actual completion date and hours recorded above. This cannot be undone.</p>
                            <form method="POST" action="{{ route('work-orders.close', $workOrder) }}" class="mt-3" onsubmit="return confirm('Approve and close this work order and advance the maintenance baseline?');">
                                @csrf
                                <x-ui.button type="submit" variant="primary">Approve and close</x-ui.button>
                            </form>
                        </div>
                    @endcan

                    <div class="mt-4 rounded-lg border border-[var(--border)] p-4">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Return for correction</h3>
                        <p class="mt-1 text-sm text-[var(--ink-muted)]">Returning preserves this submission in the event history and requires the technician to resubmit.</p>
                        <form method="POST" action="{{ route('work-orders.return', $workOrder) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <label for="reason" class="app-label">Return reason <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                                <textarea name="reason" id="reason" rows="3" required minlength="5" class="app-input mt-1.5" aria-describedby="reason-hint">{{ old('reason') }}</textarea>
                                <p id="reason-hint" class="app-help">Explain what must be corrected. Minimum 5 characters.</p>
                            </div>
                            <x-ui.button type="submit" variant="danger">Return to technician</x-ui.button>
                        </form>
                    </div>
                @else
                    <p class="mt-3 text-sm text-[var(--ink-muted)]">This work order has been submitted and is awaiting Chief Engineer review. No action is required from you.</p>
                @endcan
            @else
                <p class="mt-2 text-sm text-[var(--ink-muted)]">This work order is closed and cannot be modified. The maintenance baseline was advanced when it was approved.</p>
            @endif
        </x-ui.card>

        <section class="app-card overflow-hidden" aria-labelledby="spare-parts-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="spare-parts-heading" class="text-sm font-semibold text-[var(--ink)]">Spare parts issued</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Stock is consumed only when a spare part is issued here. Closing the work order does not deduct additional stock.</p>
                </div>
            </div>

            @if ($workOrder->spareMovements->isEmpty())
                <x-ui.empty-state title="No spare parts issued to this work order." description="Issued parts and their stock movements will be listed here." />
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col" class="hidden sm:table-cell">Occurred</th>
                                <th scope="col">Item</th>
                                <th scope="col" class="hidden sm:table-cell">Type</th>
                                <th scope="col" class="text-right">Quantity</th>
                                <th scope="col" class="hidden text-right md:table-cell">Balance after</th>
                                <th scope="col" class="hidden lg:table-cell">Actor</th>
                                <th scope="col" class="hidden xl:table-cell">Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($workOrder->spareMovements->sortByDesc('occurred_at') as $movement)
                                <tr>
                                    <td class="hidden whitespace-nowrap sm:table-cell">{{ $movement->occurred_at->format('Y-m-d H:i') }}</td>
                                    <td>
                                        <a href="{{ route('spares.show', $movement->spareItem) }}">{{ $movement->spareItem->code }}</a>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">{{ $movement->spareItem->description }}</span>
                                        <span class="mt-0.5 block whitespace-nowrap text-xs text-[var(--ink-subtle)] sm:hidden">{{ $movement->occurred_at->format('Y-m-d H:i') }}</span>
                                        <span class="mt-1 block sm:hidden"><x-ui.movement-type-badge :type="$movement->movement_type" /></span>
                                    </td>
                                    <td class="hidden sm:table-cell"><x-ui.movement-type-badge :type="$movement->movement_type" /></td>
                                    <td class="whitespace-nowrap text-right font-medium text-[var(--ink)]">
                                        {{ number_format((float) $movement->quantity_delta, 2) }} {{ $movement->spareItem->unit }}
                                        <span class="mt-0.5 block text-xs font-normal text-[var(--ink-subtle)] md:hidden">Balance {{ number_format((float) $movement->balance_after, 2) }} {{ $movement->spareItem->unit }}</span>
                                    </td>
                                    <td class="hidden whitespace-nowrap text-right md:table-cell">{{ number_format((float) $movement->balance_after, 2) }} {{ $movement->spareItem->unit }}</td>
                                    <td class="hidden lg:table-cell">{{ $movement->actor->name }}</td>
                                    <td class="hidden xl:table-cell">{{ $movement->reason ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @can('issueSpare', $workOrder)
                <div class="border-t border-[var(--border)] p-4">
                    <h3 class="text-sm font-semibold text-[var(--ink)]">Issue a spare part</h3>
                    <p class="mt-1 text-sm text-[var(--ink-muted)]">Issuing consumes available stock and records a movement against this work order.</p>
                    <form method="POST" action="{{ route('work-orders.spares.store', $workOrder) }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4" onsubmit="const button=this.querySelector('button[type=submit]'); if(button){button.disabled=true;button.textContent='Processing...';}">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                        <div class="lg:col-span-2">
                            <label for="spare_item_id" class="app-label">Spare item <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                            <select name="spare_item_id" id="spare_item_id" required class="app-input mt-1.5">
                                <option value="">Select an active item</option>
                                @foreach ($spareItems as $spareItem)
                                    <option value="{{ $spareItem->id }}" @selected(old('spare_item_id') === $spareItem->id)>
                                        {{ $spareItem->code }} — {{ $spareItem->description }} ({{ number_format((float) $spareItem->quantity_on_hand, 2) }} {{ $spareItem->unit }} available)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="issue_quantity" class="app-label">Quantity <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                            <input type="number" step="0.01" min="0.01" name="quantity" id="issue_quantity" value="{{ old('quantity') }}" required class="app-input mt-1.5">
                        </div>
                        <div>
                            <label for="issue_reason" class="app-label">Reason (optional)</label>
                            <input type="text" name="reason" id="issue_reason" value="{{ old('reason') }}" class="app-input mt-1.5">
                        </div>
                        <div class="sm:col-span-2 lg:col-span-4">
                            <x-ui.button type="submit" variant="primary">Issue spare part</x-ui.button>
                        </div>
                    </form>
                </div>
            @elseif ($workOrder->state->isActive())
                <p class="border-t border-[var(--border)] p-4 text-sm text-[var(--ink-muted)]">Only the assigned technician or the Chief Engineer can issue spare parts to this work order.</p>
            @else
                <p class="border-t border-[var(--border)] p-4 text-sm text-[var(--ink-muted)]">Spare parts cannot be issued to a closed work order.</p>
            @endif
        </section>

        <x-ui.card>
            <h2 class="text-sm font-semibold text-[var(--ink)]">Event history</h2>
            @if ($workOrder->events->isEmpty())
                <p class="mt-2 text-sm text-[var(--ink-muted)]">No events recorded.</p>
            @else
                <ol class="mt-3 space-y-3">
                    @foreach ($workOrder->events->sortBy('occurred_at') as $event)
                        <li class="flex flex-wrap items-baseline gap-x-2 gap-y-1 border-l-2 border-[var(--border)] pl-3 text-sm">
                            <span class="font-semibold text-[var(--ink)]">{{ \Illuminate\Support\Str::headline($event->event_type->value) }}</span>
                            <span class="text-[var(--ink-subtle)]">{{ $event->occurred_at->format('Y-m-d H:i') }}</span>
                            <span class="text-[var(--ink-muted)]">by {{ $event->actor->name }}</span>
                            @if ($event->from_state || $event->to_state)
                                <span class="text-xs text-[var(--ink-subtle)]">{{ $event->from_state?->label() ?? '—' }} → {{ $event->to_state?->label() ?? '—' }}</span>
                            @endif
                            @if ($event->reason)
                                <span class="w-full text-xs text-[var(--ink-muted)]">{{ $event->reason }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-ui.card>
    </div>
@endsection
