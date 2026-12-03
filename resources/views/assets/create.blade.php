@extends('layouts.app')

@section('title', 'New asset')

@section('content')
    <x-ui.page-header
        title="New asset"
        description="Register a vessel asset with its subsystem, criticality, service status and metering configuration."
    />

    <form method="POST" action="{{ route('assets.store') }}" class="mx-auto max-w-3xl">
        @csrf
        <div class="app-card p-6">
            @include('assets._form', ['asset' => null])
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <x-ui.button :href="route('assets.index')" variant="secondary">Cancel</x-ui-button>
            <x-ui.button type="submit" variant="primary">Create asset</x-ui.button>
        </div>
    </form>
@endsection
