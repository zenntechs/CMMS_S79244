@props(['title' => 'Nothing here yet', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-[var(--surface-muted)] text-[var(--ink-subtle)]">
        <x-icon name="spares" class="h-6 w-6" />
    </span>
    <p class="mt-4 text-sm font-semibold text-[var(--ink)]">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-[var(--ink-muted)]">{{ $description }}</p>
    @endif
    @isset($slot)
        <div class="mt-4">{{ $slot }}</div>
    @endisset
</div>
