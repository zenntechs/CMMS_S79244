@props(['value'])

@if (is_null($value))
    <span class="badge badge-neutral">null</span>
@elseif (is_bool($value))
    <span class="badge {{ $value ? 'badge-success' : 'badge-neutral' }}">{{ $value ? 'true' : 'false' }}</span>
@elseif (is_int($value) || is_float($value))
    <span class="font-mono text-xs text-[var(--ink)]">{{ $value }}</span>
@else
    <span class="whitespace-pre-wrap break-words font-mono text-xs text-[var(--ink)]">{{ $value }}</span>
@endif
