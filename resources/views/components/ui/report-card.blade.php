@props(['title', 'description', 'href', 'icon' => 'reports', 'meta' => null])

<a
    href="{{ $href }}"
    {{ $attributes->merge(['class' => 'app-card group flex h-full flex-col gap-3 p-5 transition hover:border-[var(--primary)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--ring)]']) }}
>
    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[var(--surface-muted)] text-[var(--primary)]">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <span class="block">
        <span class="block text-sm font-semibold text-[var(--ink)]">{{ $title }}</span>
        <span class="mt-1 block text-sm text-[var(--ink-muted)]">{{ $description }}</span>
    </span>
    <span class="mt-auto flex flex-wrap items-center gap-2 text-xs text-[var(--ink-subtle)]">
        <span class="font-medium text-[var(--primary)]">Open report →</span>
        @if ($meta)
            <span>· {{ $meta }}</span>
        @endif
    </span>
</a>
