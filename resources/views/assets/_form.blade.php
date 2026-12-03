@php
    $vessels = $vessels ?? \App\Models\Vessel::orderBy('name')->get();
@endphp

<div class="space-y-6">
    <fieldset class="space-y-4">
        <legend class="text-sm font-semibold text-[var(--ink)]">Asset identity</legend>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="vessel_id" class="app-label">Vessel <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                <select id="vessel_id" name="vessel_id" required class="app-input mt-1.5"
                        @if ($errors->has('vessel_id')) aria-invalid="true" aria-describedby="vessel_id-error" @endif>
                    @foreach ($vessels as $vessel)
                        <option value="{{ $vessel->id }}" @selected(old('vessel_id', $asset?->vessel_id) === $vessel->id)>{{ $vessel->name }} ({{ $vessel->code }})</option>
                    @endforeach
                </select>
                @error('vessel_id')<p id="vessel_id-error" class="app-error">{{ $message }}</p>@enderror
            </div>

            <x-ui.input name="code" label="Asset code" :value="$asset?->code" required maxlength="20" hint="Short operational identifier, for example A01." />
        </div>

        <x-ui.input name="name" label="Asset name" :value="$asset?->name" required maxlength="120" />
        <x-ui.input name="subsystem" label="Subsystem" :value="$asset?->subsystem" required maxlength="80" hint="Engineering system used to group this asset, for example Propulsion." />
    </fieldset>

    <fieldset class="space-y-4 border-t border-[var(--border)] pt-6">
        <legend class="text-sm font-semibold text-[var(--ink)]">Classification and location</legend>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.input name="location" label="Location" :value="$asset?->location" maxlength="120" hint="Physical location on board, where recorded." />

            <div>
                <label for="criticality" class="app-label">Criticality <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                <select id="criticality" name="criticality" required class="app-input mt-1.5"
                        @if ($errors->has('criticality')) aria-invalid="true" aria-describedby="criticality-error" @endif>
                    @foreach (\App\Enums\Criticality::cases() as $criticality)
                        <option value="{{ $criticality->value }}" @selected(old('criticality', $asset?->criticality?->value) === $criticality->value)>{{ $criticality->label() }}</option>
                    @endforeach
                </select>
                @error('criticality')<p id="criticality-error" class="app-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="service_status" class="app-label">Service status <span class="text-[var(--danger)]" aria-hidden="true">*</span></label>
                <select id="service_status" name="service_status" required class="app-input mt-1.5"
                        @if ($errors->has('service_status')) aria-invalid="true" aria-describedby="service_status-error" @endif>
                    @foreach (\App\Enums\ServiceStatus::cases() as $serviceStatus)
                        <option value="{{ $serviceStatus->value }}" @selected(old('service_status', $asset?->service_status?->value) === $serviceStatus->value)>{{ $serviceStatus->label() }}</option>
                    @endforeach
                </select>
                @error('service_status')<p id="service_status-error" class="app-error">{{ $message }}</p>@enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="border-t border-[var(--border)] pt-6">
        <legend class="text-sm font-semibold text-[var(--ink)]">Metering</legend>
        <label class="mt-3 flex items-start gap-3 text-sm text-[var(--ink)]">
            <input type="checkbox" name="has_hour_meter" value="1" @checked(old('has_hour_meter', $asset?->has_hour_meter))
                   class="mt-0.5 h-4 w-4 rounded border-[var(--border-strong)] text-[var(--primary)] focus:ring-[var(--ring)]">
            <span>
                <span class="font-medium">Has running-hour meter</span>
                <span class="mt-0.5 block text-xs text-[var(--ink-subtle)]">Running-hour maintenance plans and meter readings require a meter.</span>
            </span>
        </label>
    </fieldset>
</div>
