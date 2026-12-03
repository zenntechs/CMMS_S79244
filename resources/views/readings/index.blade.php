@extends('layouts.app')

@section('title', 'Meter readings — '.$asset->code)

@section('content')
    @php
        $chronological = $readings->getCollection()->reverse()->values();
        $chartPoints = null;
        $chartCoordinates = collect();
        if ($asset->has_hour_meter && $chronological->count() >= 2) {
            $values = $chronological->map(fn ($reading) => (float) $reading->reading_hours);
            $minimum = $values->min();
            $maximum = $values->max();
            $range = max($maximum - $minimum, 0.01);
            $lastIndex = $values->count() - 1;

            $chartCoordinates = $values->map(function (float $value, int $index) use ($lastIndex, $minimum, $range) {
                $x = 40 + (($lastIndex > 0 ? $index / $lastIndex : 0) * 520);
                $y = 125 - ((($value - $minimum) / $range) * 95);

                return ['x' => round($x, 1), 'y' => round($y, 1)];
            });

            $chartPoints = $chartCoordinates->map(fn (array $point) => $point['x'].','.$point['y'])->implode(' ');
        }
    @endphp

    <x-ui.page-header
        :title="'Meter readings — '.$asset->code"
        :description="$asset->name.' · '.$asset->service_status->label()"
    >
        <x-slot:actions>
            <x-ui.button :href="route('assets.show', $asset)" variant="secondary" size="sm">Back to asset</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="space-y-5">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Meter summary">
            <x-ui.stat-card label="Current hours" :value="$latest ? number_format((float) $latest->reading_hours, 2) : '—'" :hint="$asset->has_hour_meter ? 'Latest accepted cumulative reading' : 'No hour meter installed'" icon="readings" />
            <x-ui.stat-card label="Last accepted reading" :value="$latest?->localReadingAt()->format('Y-m-d') ?? '—'" :hint="$latest?->localReadingAt()->format('H:i:s') ?? 'No reading recorded'" icon="dashboard" />
            <x-ui.stat-card label="Recorded readings" :value="$readings->total()" :hint="$readings->total() === 1 ? 'Accepted reading on record' : 'Accepted readings on record'" icon="audit" />
            <x-ui.stat-card label="Meter unit" :value="$asset->has_hour_meter ? ($asset->meter_unit ?: 'hours') : 'None'" hint="Running-hour meter configuration" icon="vessel" />
        </section>

        <x-ui.alert tone="info">
            <span class="font-semibold text-[var(--ink)]">Cumulative readings.</span>
            Running hours cannot decrease. A new reading must be equal to or greater than the latest accepted value, and future timestamps are rejected.
        </x-ui.alert>

        @can('recordReading', $asset)
            @if ($asset->has_hour_meter)
                <section class="app-card" aria-labelledby="record-reading-heading">
                    <div class="app-card-header">
                        <div>
                            <h2 id="record-reading-heading" class="text-sm font-semibold text-[var(--ink)]">Record a reading</h2>
                            <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Enter the current cumulative running hours and the reading timestamp.</p>
                        </div>
                    </div>
                    <div class="app-card-body">
                        @include('readings._form')
                    </div>
                </section>
            @endif
        @endcan

        @if (! $asset->has_hour_meter)
            <section class="app-card p-6 text-sm text-[var(--ink-muted)]">
                This asset has no running-hour meter, so readings do not apply.
            </section>
        @else
            <section class="app-card" aria-labelledby="reading-history-heading">
                <div class="app-card-header">
                    <div>
                        <h2 id="reading-history-heading" class="text-sm font-semibold text-[var(--ink)]">Reading history</h2>
                        <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Newest accepted reading first. Values are displayed in Asia/Kuala_Lumpur time.</p>
                    </div>
                    @if ($chartPoints !== null)
                        <x-ui.status-badge tone="info">{{ $chronological->count() }} plotted readings</x-ui.status-badge>
                    @endif
                </div>

                @if ($chartPoints !== null)
                    <div class="border-b border-[var(--border)] px-6 py-5">
                        <p class="text-xs font-semibold uppercase tracking-[0.08em] text-[var(--ink-subtle)]">Cumulative running hours · oldest to newest</p>
                        <svg viewBox="0 0 600 150" class="mt-3 h-40 w-full" role="img"
                             aria-label="Trend of {{ $chronological->count() }} accepted running-hour readings from {{ number_format((float) $chronological->first()->reading_hours, 2) }} to {{ number_format((float) $chronological->last()->reading_hours, 2) }} hours.">
                            <line x1="40" y1="125" x2="560" y2="125" stroke="var(--border)" stroke-width="1" />
                            <line x1="40" y1="30" x2="560" y2="30" stroke="var(--border)" stroke-width="1" stroke-dasharray="3 4" />
                            <polyline points="{{ $chartPoints }}" fill="none" stroke="var(--primary)" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" />
                            @foreach ($chartCoordinates as $point)
                                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="3" fill="var(--surface)" stroke="var(--primary)" stroke-width="2" />
                            @endforeach
                        </svg>
                        <div class="mt-1 flex items-center justify-between text-xs text-[var(--ink-subtle)]">
                            <span>Earliest plotted reading</span>
                            <span>Latest plotted reading</span>
                        </div>
                        <p class="mt-2 text-xs text-[var(--ink-subtle)]">The chart shows the current page of {{ $chronological->count() }} accepted readings. Exact values and timestamps are listed below.</p>
                    </div>
                @endif

                @if ($readings->isEmpty())
                    <x-ui.empty-state title="No readings recorded yet." description="Accepted running-hour readings will appear here with their timestamp and recorded-by information." />
                @else
                    <div class="overflow-x-auto">
                        <table class="app-table">
                            <thead>
                                <tr>
                                    <th scope="col">Reading at</th>
                                    <th scope="col">Running hours</th>
                                    <th scope="col" class="hidden md:table-cell">Recorded by</th>
                                    <th scope="col" class="hidden md:table-cell">Note</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($readings as $reading)
                                    <tr>
                                        <td>
                                            <span class="whitespace-nowrap">{{ $reading->localReadingAt()->toDateTimeString() }}</span>
                                            <span class="mt-0.5 block text-xs text-[var(--ink-subtle)] md:hidden">
                                                {{ $reading->recordedBy?->name ?? '—' }}@if ($reading->note) · {{ $reading->note }}@endif
                                            </span>
                                        </td>
                                        <td class="font-medium text-[var(--ink)]">{{ number_format((float) $reading->reading_hours, 2) }}</td>
                                        <td class="hidden md:table-cell">{{ $reading->recordedBy?->name ?? '—' }}</td>
                                        <td class="hidden md:table-cell">{{ $reading->note ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($readings->hasPages())
                        <div class="border-t border-[var(--border)] px-4 py-3">
                            {{ $readings->links() }}
                        </div>
                    @endif
                @endif
            </section>
        @endif
    </div>
@endsection
