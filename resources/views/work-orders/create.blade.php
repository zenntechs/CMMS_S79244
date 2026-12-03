@extends('layouts.app')

@section('title', 'New work order')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-ui.page-header
            title="New work order"
            description="Create one execution of an active maintenance plan and assign it to an active technician."
            :breadcrumbs="['Work orders' => route('work-orders.index'), 'New work order' => null]"
        />

        <div class="space-y-5">
            <x-ui.alert tone="info">
                <p class="font-medium text-[var(--ink)]">One active work order per plan</p>
                <p class="mt-1">A plan can have at most one work order in Open, In progress or Submitted state. Close or complete the existing work order before creating another.</p>
            </x-ui.alert>

            @if ($errors->any())
                <x-ui.alert tone="danger">
                    <p class="font-medium">The work order could not be created.</p>
                    <ul class="mt-1 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('work-orders.store') }}" class="app-card space-y-5 p-6">
                @csrf

                <div>
                    <label for="plan_id" class="app-label">Maintenance plan <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                    <select id="plan_id" name="plan_id" class="app-input mt-1.5" required aria-describedby="plan_id-hint">
                        <option value="">Select an active plan</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}" data-asset="{{ $plan->asset_id }}" @selected(old('plan_id') === $plan->id)>
                                {{ $plan->code }} — {{ $plan->asset->code }} ({{ $plan->task_description }})
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="asset_id" id="asset_id" value="{{ old('asset_id') }}">
                    <p id="plan_id-hint" class="app-help">Only active plans are listed. The asset is linked automatically from the selected plan.</p>
                    @error('plan_id') <p class="app-error">{{ $message }}</p> @enderror
                    @error('asset_id') <p class="app-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="assigned_to" class="app-label">Assign to technician <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                    <select id="assigned_to" name="assigned_to" class="app-input mt-1.5" required aria-describedby="assigned_to-hint">
                        <option value="">Select an active technician</option>
                        @foreach ($technicians as $technician)
                            <option value="{{ $technician->id }}" @selected(old('assigned_to') === $technician->id)>{{ $technician->name }} ({{ $technician->email }})</option>
                        @endforeach
                    </select>
                    <p id="assigned_to-hint" class="app-help">Only active technicians with the Technician role can be assigned.</p>
                    @error('assigned_to') <p class="app-error">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap gap-3 border-t border-[var(--border)] pt-5">
                    <x-ui.button type="submit" variant="primary">Create work order</x-ui.button>
                    <x-ui.button :href="route('work-orders.index')" variant="secondary">Cancel</x-ui.button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const plan = document.getElementById('plan_id');
            const asset = document.getElementById('asset_id');
            function syncAsset() {
                const option = plan.options[plan.selectedIndex];
                asset.value = option && option.dataset.asset ? option.dataset.asset : '';
            }
            plan.addEventListener('change', syncAsset);
            syncAsset();
        })();
    </script>
@endsection
