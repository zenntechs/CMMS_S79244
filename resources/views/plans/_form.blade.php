@php
    $assets = $assets ?? \App\Models\Asset::orderBy('code')->get();
@endphp

<div class="space-y-6">
    <fieldset class="space-y-4">
        <legend class="text-sm font-semibold text-[var(--ink)]">Plan identity</legend>

        <div>
            <label for="asset_id" class="app-label">Asset <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
            <select id="asset_id" name="asset_id" required class="app-input mt-1.5"
                    @if ($errors->has('asset_id')) aria-invalid="true" aria-describedby="asset_id-error" @endif>
                @foreach ($assets as $assetOption)
                    <option value="{{ $assetOption->id }}" @selected(old('asset_id', $plan?->asset_id) === $assetOption->id)>{{ $assetOption->code }} — {{ $assetOption->name }}{{ $assetOption->has_hour_meter ? '' : ' (no hour meter)' }}</option>
                @endforeach
            </select>
            <p class="app-help">Running-hour and dual plans require an asset with a running-hour meter.</p>
            @error('asset_id')<p id="asset_id-error" class="app-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="code" label="Plan code" :value="$plan?->code" required maxlength="20" hint="Short unique plan identifier, for example P01." />
        </div>

        <div>
            <label for="task_description" class="app-label">Task description <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
            <textarea id="task_description" name="task_description" required rows="3" class="app-input mt-1.5"
                      @if ($errors->has('task_description')) aria-invalid="true" aria-describedby="task_description-error" @endif>{{ old('task_description', $plan?->task_description) }}</textarea>
            @error('task_description')<p id="task_description-error" class="app-error">{{ $message }}</p>@enderror
        </div>
    </fieldset>

    <fieldset class="space-y-4 border-t border-[var(--border)] pt-6">
        <legend class="text-sm font-semibold text-[var(--ink)]">Maintenance trigger</legend>

        <div>
            <label for="trigger_type" class="app-label">Trigger type <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
            <select id="trigger_type" name="trigger_type" required class="app-input mt-1.5"
                    @if ($errors->has('trigger_type')) aria-invalid="true" aria-describedby="trigger_type-error" @enderror>
                @foreach (\App\Enums\PlanTrigger::cases() as $trigger)
                    <option value="{{ $trigger->value }}" @selected(old('trigger_type', $plan?->trigger_type?->value) === $trigger->value)>{{ $trigger->label() }}</option>
                @endforeach
            </select>
            <p class="app-help">Calendar uses a date interval. Running hours uses meter readings. Dual uses both and becomes due when either threshold is reached (OR rule).</p>
            @error('trigger_type')<p id="trigger_type-error" class="app-error">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="interval_days" label="Interval (days)" type="number" :value="$plan?->interval_days" min="1" hint="Used by calendar and dual plans." />
            <x-ui.input name="interval_hours" label="Interval (hours)" type="number" step="0.01" :value="$plan?->interval_hours" min="0.01" hint="Used by running-hour and dual plans." />
        </div>
    </fieldset>

    <fieldset class="space-y-4 border-t border-[var(--border)] pt-6">
        <legend class="text-sm font-semibold text-[var(--ink)]">Last approved baseline</legend>
        <p class="text-xs text-[var(--ink-subtle)]">The baseline anchors the next threshold. Calendar uses the last completion date; running-hour maintenance uses the last completion hours.</p>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="last_completion_date" label="Last completion date" type="date" :value="$plan?->last_completion_date?->toDateString()" hint="Required for calendar and dual plans." />
            <x-ui.input name="last_completion_hours" label="Last completion hours" type="number" step="0.01" :value="$plan?->last_completion_hours" min="0" hint="Required for running-hour and dual plans." />
        </div>
    </fieldset>

    <fieldset class="border-t border-[var(--border)] pt-6">
        <legend class="text-sm font-semibold text-[var(--ink)]">Source</legend>
        <div class="mt-3">
            <x-ui.input name="source_label" label="Source label" :value="$plan?->source_label ?? 'Synthetic teaching scenario'" required maxlength="120" hint="Records where the maintenance requirement originates." />
        </div>
    </fieldset>
</div>
