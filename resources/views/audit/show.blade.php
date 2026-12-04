@extends('layouts.app')

@section('title', 'Audit event')

@section('content')
    @php
        $decodedBefore = json_decode($before);
        $decodedAfter = json_decode($after);
    @endphp

    <x-ui.page-header
        title="Audit event #{{ $event->id }}"
        description="Read-only event record. Payloads are shown exactly as supplied by the controller after recursive sensitive-value redaction."
        :breadcrumbs="['Audit log' => route('audit.index'), 'Event #'.$event->id => null]"
    >
        <x-slot:actions>
            <x-ui.button :href="route('audit.index')" variant="secondary">Back to audit log</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <section class="app-card" aria-labelledby="audit-identity-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="audit-identity-heading" class="text-sm font-semibold text-[var(--ink)]">Event identity</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Recorded action, actor, affected entity and reason.</p>
                </div>
                <x-ui.audit-action-badge :action="$event->action" />
            </div>
            <dl class="grid gap-x-6 gap-y-4 p-5 sm:grid-cols-2 xl:grid-cols-3">
                <div class="min-w-0">
                    <dt class="text-xs font-medium uppercase tracking-wide text-[var(--ink-subtle)]">Occurred</dt>
                    <dd class="mt-1 whitespace-nowrap text-sm text-[var(--ink)]">{{ $event->occurred_at->format('Y-m-d H:i:s') }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs font-medium uppercase tracking-wide text-[var(--ink-subtle)]">Action identifier</dt>
                    <dd class="mt-1 break-words font-mono text-sm text-[var(--ink)]">{{ $event->action }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs font-medium uppercase tracking-wide text-[var(--ink-subtle)]">Actor</dt>
                    <dd class="mt-1 text-sm text-[var(--ink)]">{{ $event->actor?->name ?? 'System' }}</dd>
                    <dd class="mt-0.5 break-words text-xs text-[var(--ink-subtle)]">{{ $event->actor?->email ?? 'No actor recorded' }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs font-medium uppercase tracking-wide text-[var(--ink-subtle)]">Entity type</dt>
                    <dd class="mt-1 break-words text-sm text-[var(--ink)]">{{ $event->entity_type }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs font-medium uppercase tracking-wide text-[var(--ink-subtle)]">Entity ID</dt>
                    <dd class="mt-1 break-all font-mono text-xs text-[var(--ink)]">{{ $event->entity_id }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs font-medium uppercase tracking-wide text-[var(--ink-subtle)]">Reason</dt>
                    <dd class="mt-1 whitespace-pre-wrap break-words text-sm text-[var(--ink)]">{{ $event->reason ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="audit-payload-heading">
            <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 id="audit-payload-heading" class="text-sm font-semibold text-[var(--ink)]">Recorded before and after</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Only fields stored on this event are shown. A recorded null is labelled null; absent fields were not part of the payload. Sensitive values are replaced with [redacted] before rendering.</p>
                </div>
            </div>

            <div class="grid gap-4 xl:grid-cols-2">
                <div class="app-card overflow-hidden">
                    <div class="app-card-header">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">Before</h3>
                        @if (is_null($decodedBefore))
                            <x-ui.status-badge tone="neutral">No payload</x-ui.status-badge>
                        @endif
                    </div>
                    <div class="p-5">
                        @if (is_null($decodedBefore))
                            <p class="text-sm text-[var(--ink-subtle)]">No before payload was recorded for this event.</p>
                        @else
                            <x-ui.audit-value :value="$decodedBefore" />
                        @endif
                    </div>
                </div>

                <div class="app-card overflow-hidden">
                    <div class="app-card-header">
                        <h3 class="text-sm font-semibold text-[var(--ink)]">After</h3>
                        @if (is_null($decodedAfter))
                            <x-ui.status-badge tone="neutral">No payload</x-ui.status-badge>
                        @endif
                    </div>
                    <div class="p-5">
                        @if (is_null($decodedAfter))
                            <p class="text-sm text-[var(--ink-subtle)]">No after payload was recorded for this event.</p>
                        @else
                            <x-ui.audit-value :value="$decodedAfter" />
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
