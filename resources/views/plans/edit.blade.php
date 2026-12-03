@extends('layouts.app')

@section('title', 'Edit maintenance plan')

@section('content')
    <x-ui.page-header
        :title="'Edit maintenance plan '.$plan->code"
        description="Update the plan trigger, maintenance interval, approved baseline or source label."
    >
        <x-slot:actions>
            <x-ui.button :href="route('plans.show', $plan)" variant="secondary" size="sm">View plan</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <form method="POST" action="{{ route('plans.update', $plan) }}" class="mx-auto max-w-3xl">
        @csrf
        @method('PUT')
        <div class="app-card p-6">
            @include('plans._form', ['plan' => $plan])
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <x-ui.button :href="route('plans.show', $plan)" variant="secondary">Cancel</x-ui-button>
            <x-ui.button type="submit" variant="primary">Save changes</x-ui.button>
        </div>
    </form>
@endsection
