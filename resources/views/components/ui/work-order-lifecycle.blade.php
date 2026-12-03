@props(['state', 'returned' => false])

@php
    use App\Enums\WorkOrderState;

    $current = $state instanceof WorkOrderState ? $state : WorkOrderState::from((string) $state);
    $steps = [
        ['state' => WorkOrderState::Open, 'label' => 'Open', 'description' => 'Created and assigned'],
        ['state' => WorkOrderState::InProgress, 'label' => 'In progress', 'description' => 'Work under way'],
        ['state' => WorkOrderState::Submitted, 'label' => 'Submitted', 'description' => 'Awaiting review'],
        ['state' => WorkOrderState::Closed, 'label' => 'Closed', 'description' => 'Approved and closed'],
    ];

    $order = [
        WorkOrderState::Open->value => 0,
        WorkOrderState::InProgress->value => 1,
        WorkOrderState::Submitted->value => 2,
        WorkOrderState::Closed->value => 3,
    ];
    $currentIndex = $order[$current->value];
@endphp

<div {{ $attributes->merge(['class' => 'app-card p-5']) }}>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-semibold text-[var(--ink)]">Lifecycle</h2>
        @if ($returned && $current === WorkOrderState::InProgress)
            <x-ui.status-badge tone="warning" :dot="true">Returned for correction</x-ui.status-badge>
        @endif
    </div>

    <ol class="mt-4 grid gap-3 sm:grid-cols-4" aria-label="Work-order lifecycle">
        @foreach ($steps as $index => $step)
            @php
                $isCurrent = $index === $currentIndex;
                $isComplete = $index < $currentIndex;
                $isPending = $index > $currentIndex;
                $isReturnedStage = $returned && $current === WorkOrderState::InProgress && $step['state'] === WorkOrderState::Submitted;
            @endphp
            <li @if ($isCurrent) aria-current="step" @endif class="relative flex gap-3 sm:block">
                <div class="flex items-center gap-2 sm:mb-2">
                    <span @class([
                        'flex h-7 w-7 flex-none items-center justify-center rounded-full text-xs font-semibold',
                        'bg-[var(--success)] text-white' => $isComplete,
                        'bg-[var(--primary)] text-white' => $isCurrent,
                        'bg-[var(--surface-muted)] text-[var(--ink-subtle)]' => $isPending || $isReturnedStage,
                    ]) aria-hidden="true">
                        @if ($isComplete)
                            ✓
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <span @class([
                        'text-sm font-semibold',
                        'text-[var(--ink)]' => $isCurrent || $isComplete,
                        'text-[var(--ink-subtle)]' => $isPending,
                    ])>{{ $step['label'] }}</span>
                </div>
                <p class="text-xs leading-5 text-[var(--ink-subtle)]">
                    @if ($isReturnedStage && $isPending)
                        Reset by return for correction; not complete.
                    @else
                        {{ $step['description'] }}
                    @endif
                </p>
                @if ($isCurrent)
                    <span class="sr-only">Current stage</span>
                @endif
            </li>
        @endforeach
    </ol>

    @if ($returned && $current === WorkOrderState::InProgress)
        <p class="mt-4 rounded-lg border-l-4 border-[var(--warning)] bg-[var(--surface-muted)] px-3 py-2 text-xs text-[var(--ink-muted)]">
            This work order was returned to the technician. The previous submission is not treated as complete; the technician must correct the work and submit it again.
        </p>
    @endif
</div>
