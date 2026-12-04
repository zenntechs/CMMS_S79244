<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>403 — Forbidden — {{ config('app.name') }}</title>

    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full flex-col font-sans antialiased">
    <a href="#error-content" class="skip-link">Skip to main content</a>

    <header class="border-b border-[var(--border)] bg-[var(--surface)]">
        <div class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-4 py-4 sm:px-6">
            <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex min-w-0 items-center gap-2.5" aria-label="Shipyard CMMS home">
                <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-gradient-to-br from-[#0369a1] to-[#06b6d4] text-white">
                    <x-icon name="anchor" class="h-5 w-5" />
                </span>
                <span class="truncate text-sm font-semibold tracking-tight text-[var(--ink)]">Shipyard CMMS</span>
            </a>

            <button
                type="button"
                class="inline-flex h-9 w-9 flex-none items-center justify-center rounded-lg border border-[var(--border)] bg-[var(--surface)] text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                data-theme-toggle
                aria-pressed="false"
                aria-label="Switch to dark theme"
                title="Switch to dark theme"
            >
                <x-icon name="sun" class="theme-icon-light h-5 w-5" />
                <x-icon name="moon" class="theme-icon-dark h-5 w-5" />
            </button>
        </div>
    </header>

    <main id="error-content" class="flex flex-1 items-center justify-center px-4 py-12 sm:px-6">
        <div class="app-card w-full max-w-lg p-6 text-center sm:p-8" aria-labelledby="error-heading" tabindex="-1">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-[var(--surface-muted)] text-[var(--danger)]" aria-hidden="true">
                <x-icon name="audit" class="h-6 w-6" />
            </span>
            <p class="mt-4 text-xs font-semibold uppercase tracking-[0.12em] text-[var(--danger)]">403 — Forbidden</p>
            <h1 id="error-heading" class="mt-1 text-2xl font-semibold tracking-tight text-[var(--ink)]">Permission denied</h1>
            <p class="mt-3 text-sm leading-relaxed text-[var(--ink-muted)]">
                Your account is signed in, but it does not hold the role required for this page.
                The request was rejected on the server; nothing was changed.
            </p>

            <div class="mt-6 flex justify-center">
                <x-ui.button :href="auth()->check() ? route('dashboard') : route('login')" variant="primary">
                    {{ auth()->check() ? 'Back to dashboard' : 'Go to sign in' }}
                </x-ui.button>
            </div>
        </div>
    </main>

    <footer class="border-t border-[var(--border)] px-4 py-4 text-center text-xs text-[var(--ink-subtle)]">
        MNA4003 · Student ID S79244
    </footer>
</body>
</html>
