@props(['padded' => true])

<div {{ $attributes->merge(['class' => 'app-card']) }}>
    @if ($padded)
        <div class="app-card-body">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</div>
