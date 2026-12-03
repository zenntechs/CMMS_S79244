@props(['href', 'icon', 'active' => false])

@php
    $label = trim(strip_tags((string) $slot));
@endphp

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    title="{{ $label }}"
    {{ $attributes->merge(['class' => 'sidebar-link' . ($active ? ' is-active' : '')]) }}
>
    <x-icon :name="$icon" />
    <span class="sidebar-label">{{ $slot }}</span>
</a>
