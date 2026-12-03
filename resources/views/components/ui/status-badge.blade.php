@props(['tone' => 'neutral', 'dot' => false])

@php
    $tones = ['success', 'warning', 'danger', 'info', 'neutral'];
    $resolved = in_array($tone, $tones, true) ? $tone : 'neutral';
@endphp

<span {{ $attributes->merge(['class' => 'badge badge-' . $resolved . ($dot ? ' badge-dot' : '')]) }}>
    {{ $slot }}
</span>
