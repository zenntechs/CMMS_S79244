@extends('layouts.guest')

@section('title', 'Sign in')

@section('content')
    <div class="app-card p-6 sm:p-8">
        <div class="mb-7">
            <span class="inline-flex items-center gap-2 rounded-full bg-[var(--primary-soft)] px-3 py-1 text-xs font-semibold text-[var(--primary)]">
                <span class="h-1.5 w-1.5 rounded-full bg-[var(--accent)]"></span>
                Secure operations access
            </span>
            <h1 class="mt-4 text-2xl font-semibold tracking-tight text-[var(--ink)]">Sign in</h1>
            <p class="mt-1.5 text-sm text-[var(--ink-muted)]">Use your assigned Shipyard CMMS account to continue.</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <x-ui.input
                name="email"
                label="Email address"
                type="email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                :error="$errors->first('email')"
            />

            <x-ui.input
                name="password"
                label="Password"
                type="password"
                required
                autocomplete="current-password"
                :error="$errors->first('password')"
            />

            <div class="flex items-center justify-between gap-3">
                <label class="flex items-center gap-2 text-sm text-[var(--ink-muted)]">
                    <input
                        type="checkbox"
                        name="remember"
                        value="1"
                        class="h-4 w-4 rounded border-[var(--border-strong)] text-[var(--primary)] accent-[var(--primary)]"
                    >
                    Remember me
                </label>
            </div>

            <x-ui.button type="submit" class="w-full">Sign in</x-ui.button>
        </form>

        <p class="mt-6 border-t border-[var(--border)] pt-5 text-center text-xs text-[var(--ink-subtle)]">
            Access is restricted to authorised Chief Engineer, Technician and Viewer accounts.
        </p>
    </div>
@endsection
