@extends('layouts.app')

@section('title', 'Edit asset')

@section('content')
    <x-ui.page-header
        :title="'Edit asset '.$asset->code"
        description="Update the asset classification, service status or metering configuration."
    >
        <x-slot:actions>
            <x-ui.button :href="route('assets.show', $asset)" variant="secondary" size="sm">View asset</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="POST" action="{{ route('assets.update', $asset) }}" class="mx-auto max-w-3xl">
        @csrf
        @method('PUT')
        <div class="app-card p-6">
            @include('assets._form', ['asset' => $asset])
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <x-ui.button :href="route('assets.show', $asset)" variant="secondary">Cancel</x-ui.button>
            <x-ui.button type="submit" variant="primary">Save changes</x-ui.button>
        </div>
    </form>
@endsection
