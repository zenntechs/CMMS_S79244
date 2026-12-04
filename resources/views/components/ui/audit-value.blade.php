@props(['value', 'depth' => 0])

@php
    $isObject = is_object($value);
    $isArray = is_array($value);
    $entries = $isObject ? get_object_vars($value) : ($isArray ? $value : []);
@endphp

@if ($isObject || $isArray)
    @if (count($entries) === 0)
        <span class="text-xs italic text-[var(--ink-subtle)]">{{ $isObject ? 'Empty object' : 'Empty list' }}</span>
    @elseif ($isArray && array_is_list($entries))
        <ol class="space-y-2">
            @foreach ($entries as $index => $entry)
                <li class="flex gap-2">
                    <span class="mt-0.5 flex-none font-mono text-xs text-[var(--ink-subtle)]">{{ $index + 1 }}.</span>
                    <div class="min-w-0 flex-1">
                        <x-ui.audit-value :value="$entry" :depth="$depth + 1" />
                    </div>
                </li>
            @endforeach
        </ol>
    @else
        <dl class="{{ $depth > 0 ? 'mt-1 space-y-2 border-l border-[var(--border)] pl-3' : 'space-y-2' }}">
            @foreach ($entries as $key => $entry)
                <div class="min-w-0">
                    <dt class="break-words font-mono text-xs font-semibold text-[var(--ink-muted)]">{{ $key }}</dt>
                    <dd class="mt-0.5 min-w-0">
                        <x-ui.audit-value :value="$entry" :depth="$depth + 1" />
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif
@else
    <x-ui.audit-scalar :value="$value" />
@endif
