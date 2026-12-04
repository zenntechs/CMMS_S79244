@extends('layouts.app')

@section('title', 'Audit log')

@section('content')
    @php
        $hasFilters = collect(['action', 'actor_id', 'entity_type', 'entity_id', 'date_from', 'date_to'])
            ->contains(fn (string $key): bool => request()->filled($key));
    @endphp

    <x-ui.page-header
        title="Audit log"
        description="Append-only record of security-relevant actions. Chief Engineers and Viewers have read-only access; audit records cannot be edited or deleted."
        :breadcrumbs="['Dashboard' => route('dashboard'), 'Audit log' => null]"
    />

    <div class="space-y-5">
        <form method="GET" action="{{ route('audit.index') }}" class="app-card p-4">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="action" class="app-label">Action</label>
                    <select id="action" name="action" class="app-input mt-1.5">
                        <option value="">All actions</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="actor_id" class="app-label">Actor</label>
                    <select id="actor_id" name="actor_id" class="app-input mt-1.5">
                        <option value="">All actors</option>
                        @foreach ($actors as $actor)
                            <option value="{{ $actor->id }}" @selected(($filters['actor_id'] ?? '') === $actor->id)>{{ $actor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="entity_type" class="app-label">Entity type</label>
                    <select id="entity_type" name="entity_type" class="app-input mt-1.5">
                        <option value="">All entity types</option>
                        @foreach ($entityTypes as $entityType)
                            <option value="{{ $entityType }}" @selected(($filters['entity_type'] ?? '') === $entityType)>{{ $entityType }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.input name="entity_id" label="Entity ID" :value="$filters['entity_id'] ?? ''" placeholder="Exact entity UUID" />
                <x-ui.input name="date_from" label="Occurred from" type="date" :value="$filters['date_from'] ?? ''" />
                <x-ui.input name="date_to" label="Occurred to" type="date" :value="$filters['date_to'] ?? ''" />
                <div class="flex items-end gap-2">
                    <x-ui.button type="submit" variant="primary">Apply filters</x-ui.button>
                    <x-ui.button :href="route('audit.index')" variant="secondary">Reset</x-ui.button>
                </div>
            </div>
            @if ($errors->any())
                <div class="mt-3 space-y-1">
                    @foreach ($errors->all() as $error)
                        <p class="app-error">{{ $error }}</p>
                    @endforeach
                </div>
            @endif
        </form>

        <section class="app-card overflow-hidden" aria-labelledby="audit-register-heading">
            <div class="app-card-header">
                <div>
                    <h2 id="audit-register-heading" class="text-sm font-semibold text-[var(--ink)]">Audit register</h2>
                    <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">
                        @if ($events->total() > 0)
                            Showing {{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }} {{ \Illuminate\Support\Str::plural('event', $events->total()) }}
                        @else
                            No matching audit events
                        @endif
                    </p>
                </div>
                @if ($hasFilters)
                    <x-ui.status-badge tone="info">Filtered results</x-ui.status-badge>
                @endif
            </div>

            @if ($events->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state title="No audit events match the selected filters." description="Try a broader date range, action or entity type.">
                        <x-ui.button :href="route('audit.index')" variant="secondary" size="sm">Reset filters</x-ui.button>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="No audit events are available." description="Audited actions will appear here once they are recorded." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="app-table">
                        <thead>
                            <tr>
                                <th scope="col" class="hidden sm:table-cell">Occurred</th>
                                <th scope="col" class="hidden md:table-cell">Actor</th>
                                <th scope="col">Action</th>
                                <th scope="col" class="hidden lg:table-cell">Entity type</th>
                                <th scope="col" class="hidden 2xl:table-cell">Entity ID</th>
                                <th scope="col" class="hidden 2xl:table-cell">Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($events as $event)
                                <tr>
                                    <td class="hidden whitespace-nowrap sm:table-cell">{{ $event->occurred_at->format('Y-m-d H:i:s') }}</td>
                                    <td class="hidden md:table-cell">{{ $event->actor?->name ?? 'System' }}</td>
                                    <td>
                                        <a href="{{ route('audit.show', $event) }}" class="inline-flex">
                                            <x-ui.audit-action-badge :action="$event->action" />
                                        </a>
                                        <span class="mt-0.5 block whitespace-nowrap text-xs text-[var(--ink-subtle)] sm:hidden">{{ $event->occurred_at->format('Y-m-d H:i:s') }}</span>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] md:hidden">{{ $event->actor?->name ?? 'System' }}</span>
                                        <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] lg:hidden">{{ $event->entity_type }}</span>
                                        <span class="mt-0.5 block break-all font-mono text-[10px] leading-4 text-[var(--ink-subtle)] 2xl:hidden">{{ $event->entity_id }}</span>
                                    </td>
                                    <td class="hidden lg:table-cell">{{ $event->entity_type }}</td>
                                    <td class="hidden max-w-xs truncate font-mono text-xs 2xl:table-cell" title="{{ $event->entity_id }}">{{ $event->entity_id }}</td>
                                    <td class="hidden max-w-xs 2xl:table-cell">
                                        @if ($event->reason)
                                            <span class="block whitespace-pre-wrap break-words">{{ $event->reason }}</span>
                                        @else
                                            <span class="text-[var(--ink-subtle)]">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($events->hasPages())
                    <div class="border-t border-[var(--border)] px-4 py-3">
                        {{ $events->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
