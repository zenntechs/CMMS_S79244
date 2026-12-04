@extends('layouts.app')

@section('title', 'Reports')

@section('content')
    <x-ui.page-header
        title="Reports"
        description="Read-only reporting views built from stored maintenance, work-order, spare and movement records. Every report respects your role scope and exports only authorised matching records."
        :breadcrumbs="['Dashboard' => route('dashboard'), 'Reports' => null]"
    />

    <div class="space-y-5">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ui.report-card
                title="Maintenance due report"
                description="Active plan status, trigger cause, due date or running-hour threshold, and the latest recorded meter reading."
                :href="route('reports.maintenance')"
                icon="plan"
                meta="DueStatusCalculator"
            />
            <x-ui.report-card
                title="Work-order report"
                description="Work-order reference, plan and asset, assignment, lifecycle state and recorded creation, submission and closure dates."
                :href="route('reports.work-orders')"
                icon="work-orders"
                meta="Role scoped"
            />
            <x-ui.report-card
                title="Spare-parts inventory report"
                description="Stored on-hand balances, reorder levels and strict stock status for active and inactive items."
                :href="route('reports.spares')"
                icon="spares"
                meta="Authoritative balances"
            />
            <x-ui.report-card
                title="Spare-parts movement report"
                description="Receipts, issues, returns and adjustments with signed quantities, recorded balances, related work orders and actors."
                :href="route('reports.movements')"
                icon="readings"
                meta="Role scoped"
            />
        </div>

        <x-ui.alert tone="info">
            <p class="font-medium text-[var(--ink)]">About CSV exports</p>
            <p class="mt-1">Each report can be exported as CSV. Exports contain every record that matches the current filters and your authorised scope — not only the page currently displayed. The report definitions, columns and ordering are unchanged.</p>
        </x-ui.alert>
    </div>
@endsection
