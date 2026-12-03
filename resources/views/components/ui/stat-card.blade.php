@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'app-card block p-5 transition hover:border-[var(--border-strong)] hover:shadow-md']) }}>
@else
    <div {{ $attributes->merge(['class' => 'app-card p-5']) }}>
@endif
    <div class="flex items-start justify-between gap-3">
        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">{{ $label }}</p>
        @if ($icon)
            <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[var(--surface-muted)] text-[var(--ink-subtle)]" aria-hidden="true">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
    </div>
    <p class="mt-2 text-3xl font-semibold tracking-tight text-[var(--ink)]">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-sm text-[var(--ink-muted)]">{{ $hint }}</p>
    @endif
@if ($href)
    </a>
@else
    </div>
@endif
