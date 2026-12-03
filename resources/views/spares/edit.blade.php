@extends('layouts.app')

@section('title', 'Edit '.$spareItem->code)

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-ui.page-header
            :title="'Edit '.$spareItem->code"
            description="Update master data. Stored quantities change only through receipts, issues and adjustments."
            :breadcrumbs="['Spare parts' => route('spares.index'), $spareItem->code => route('spares.show', $spareItem), 'Edit' => null]"
        />

        <div class="space-y-5">
            @if ($errors->any())
                <x-ui.alert tone="danger">
                    <p class="font-medium">The spare item could not be updated.</p>
                    <ul class="mt-1 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('spares.update', $spareItem) }}" class="app-card space-y-5 p-6">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-ui.input name="code" label="Code" :value="$spareItem->code" required :error="$errors->first('code')" hint="Unique item code, up to 30 characters." />
                    <x-ui.input name="unit" label="Unit of measurement" :value="$spareItem->unit" required :error="$errors->first('unit')" hint="For example piece, litre or metre." />
                </div>

                <x-ui.input name="description" label="Description" :value="$spareItem->description" required :error="$errors->first('description')" />

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="reorder_level" class="app-label">Reorder level <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                        <input type="number" step="0.01" min="0" name="reorder_level" id="reorder_level" value="{{ old('reorder_level', $spareItem->reorder_level) }}" required class="app-input mt-1.5" aria-describedby="reorder_level-hint">
                        <p id="reorder_level-hint" class="app-help">The item is below reorder only when on-hand stock is strictly less than this value.</p>
                        @error('reorder_level') <p class="app-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-lg border border-[var(--border)] bg-[var(--surface-muted)] p-4">
                        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Quantity on hand</p>
                        <p class="mt-1 text-lg font-semibold text-[var(--ink)]">{{ number_format((float) $spareItem->quantity_on_hand, 2) }} {{ $spareItem->unit }}</p>
                        <p class="mt-1 text-sm text-[var(--ink-muted)]">Read-only. Use receipts or adjustments on the item page to change stock.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" id="is_active" value="1" @checked(old('is_active', $spareItem->is_active)) class="h-4 w-4 rounded border-[var(--border-strong)]">
                    <label for="is_active" class="text-sm text-[var(--ink-muted)]">Active — available for issue to active work orders</label>
                </div>

                <div class="flex flex-wrap gap-3 border-t border-[var(--border)] pt-5">
                    <x-ui.button type="submit" variant="primary">Save changes</x-ui.button>
                    <x-ui.button :href="route('spares.show', $spareItem)" variant="secondary">Cancel</x-ui.button>
                </div>
            </form>
        </div>
    </div>
@endsection
