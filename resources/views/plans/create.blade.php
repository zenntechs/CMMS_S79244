@extends('layouts.app')

@section('title', 'New maintenance plan')

@section('content')
    <x-ui.page-header
        title="New maintenance plan"
        description="Define a calendar, running-hour or dual-trigger maintenance requirement. New plans are created inactive and require activation."
    />

    <form method="POST" action="{{ route('plans.store') }}" class="mx-auto max-w-3xl">
        @csrf
        <div class="app-card p-6">
            @include('plans._form', ['plan' => null])
        </div>

        <div class="mt-4 flex flex-wrap justify-end gap-2">
            <x-ui.button :href="route('plans.index')" variant="secondary">Cancel</x-ui.button>
            <x-ui.button type="submit" variant="primary">Create plan</x-ui.button>
        </div>
    </form>
@endsection
