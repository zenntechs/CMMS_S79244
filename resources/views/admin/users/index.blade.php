@extends('layouts.app')

@section('title', 'Application users')

@section('content')
    <x-ui.page-header
        title="Application users"
        description="Chief Engineer only. This page is also a live check of the server-side role gate."
        :breadcrumbs="['Dashboard' => route('dashboard'), 'Application users' => null]"
    >
        <x-slot:actions>
            <span class="text-xs text-[var(--ink-subtle)]">{{ $users->count() }} {{ \Illuminate\Support\Str::plural('account', $users->count()) }}</span>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="app-card overflow-hidden" aria-labelledby="application-users-heading">
        <div class="app-card-header">
            <div>
                <h2 id="application-users-heading" class="text-sm font-semibold text-[var(--ink)]">Account register</h2>
                <p class="mt-0.5 text-xs text-[var(--ink-subtle)]">Read-only directory of application accounts and their role assignment.</p>
            </div>
        </div>

        @if ($users->isEmpty())
            <x-ui.empty-state title="No application accounts found." description="Seeded and created accounts will appear here." />
        @else
            <div class="overflow-x-auto">
                <table class="app-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col" class="hidden md:table-cell">Email</th>
                            <th scope="col" class="hidden lg:table-cell">Role</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr>
                                <td>
                                    <span class="font-medium text-[var(--ink)]">{{ $account->name }}</span>
                                    <span class="mt-0.5 block break-all text-xs text-[var(--ink-subtle)] md:hidden">{{ $account->email }}</span>
                                    <span class="mt-1 block text-xs text-[var(--ink-subtle)] lg:hidden">{{ $account->role->label() }}</span>
                                </td>
                                <td class="hidden break-all md:table-cell">{{ $account->email }}</td>
                                <td class="hidden whitespace-nowrap lg:table-cell">{{ $account->role->label() }}</td>
                                <td>
                                    <x-ui.status-badge :tone="$account->is_active ? 'success' : 'neutral'" :dot="true">
                                        {{ $account->is_active ? 'Active' : 'Inactive' }}
                                    </x-ui.status-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
