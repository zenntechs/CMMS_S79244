<form method="POST" action="{{ route('assets.readings.store', $asset) }}" class="space-y-4">
    @csrf

    @if ($errors->any())
        <x-ui.alert tone="danger">
            <p class="font-semibold text-[var(--ink)]">The reading could not be recorded.</p>
            <ul class="mt-1 list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.input
            name="reading_hours"
            label="Running hours"
            type="number"
            step="0.01"
            min="0"
            :value="old('reading_hours')"
            :error="$errors->first('reading_hours')"
            required
            hint="Cumulative value; cannot decrease."
        />

        <x-ui.input
            name="reading_at"
            label="Reading timestamp"
            type="datetime-local"
            :value="old('reading_at', now()->format('Y-m-d\TH:i'))"
            :error="$errors->first('reading_at')"
            required
            hint="Asia/Kuala_Lumpur; future timestamps are rejected."
        />

        <x-ui.input
            name="note"
            label="Note (optional)"
            :value="old('note')"
            maxlength="1000"
            :error="$errors->first('note')"
        />
    </div>

    <div class="flex justify-end">
        <x-ui.button type="submit" variant="primary">Record reading</x-ui.button>
    </div>
</form>
