@props(['variant' => 'primary', 'size' => null, 'href' => null, 'type' => 'button'])

@php
    $classes = trim('btn btn-' . $variant . ($size === 'sm' ? ' btn-sm' : ''));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => $type, 'class' => $classes]) }}>{{ $slot }}</button>
@endif
