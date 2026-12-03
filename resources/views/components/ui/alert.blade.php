@props(['tone' => 'info'])

@php
    $tones = ['success', 'warning', 'danger', 'info'];
    $resolved = in_array($tone, $tones, true) ? $tone : 'info';
    $role = $resolved === 'danger' ? 'alert' : 'status';
@endphp

<div {{ $attributes->merge(['class' => 'app-alert app-alert-' . $resolved]) }} role="{{ $role }}">
    <span class="mt-0.5 flex-none" aria-hidden="true">
        @if ($resolved === 'success')
            <x-icon name="audit" class="h-5 w-5" />
        @elseif ($resolved === 'danger')
            <x-icon name="close" class="h-5 w-5" />
        @elseif ($resolved === 'warning')
            <x-icon name="readings" class="h-5 w-5" />
        @else
            <x-icon name="audit" class="h-5 w-5" />
        @endif
    </span>
    <div>{{ $slot }}</div>
</div>
