@props(['title', 'description' => null, 'breadcrumbs' => []])

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div class="min-w-0">
        @if (! empty($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-[var(--ink-subtle)]">
                    @foreach ($breadcrumbs as $label => $url)
                        <li class="flex items-center gap-1.5">
                            @if (! $loop->first)
                                <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                            @endif
                            @if ($url && ! $loop->last)
                                <a href="{{ $url }}" class="hover:text-[var(--ink)]">{{ $label }}</a>
                            @else
                                <span @class(['text-[var(--ink-muted)]' => $loop->last])>{{ $label }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif

        <h1 class="text-2xl font-semibold tracking-tight text-[var(--ink)]">{{ $title }}</h1>

        @if ($description)
            <p class="mt-1 max-w-3xl text-sm text-[var(--ink-muted)]">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
