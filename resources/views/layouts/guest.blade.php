<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Sign in') — Shipyard CMMS</title>

    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased">
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <section class="relative hidden overflow-hidden bg-[#0b1526] p-12 text-white lg:flex lg:flex-col" aria-label="About Shipyard CMMS">
            <div class="absolute inset-0" aria-hidden="true">
                <div class="absolute -left-24 top-1/4 h-96 w-96 rounded-full bg-[#0369a1]/30 blur-3xl"></div>
                <div class="absolute -right-20 bottom-10 h-80 w-80 rounded-full bg-[#06b6d4]/15 blur-3xl"></div>
                <svg class="absolute inset-x-0 bottom-0 h-64 w-full text-white/[0.06]" viewBox="0 0 1200 320" fill="none" preserveAspectRatio="none">
                    <path d="M0 240c120-40 220 20 340 0s210-80 340-50 230 90 350 60 170-60 170-60v130H0V240Z" fill="currentColor" />
                    <path d="M0 270c150-30 240 30 380 10s220-60 350-35 220 55 320 40 150-35 150-35v70H0v-50Z" fill="currentColor" opacity=".7" />
                </svg>
                <svg class="absolute inset-0 h-full w-full text-white/[0.035]" aria-hidden="true">
                    <defs>
                        <pattern id="maritime-grid" width="48" height="48" patternUnits="userSpaceOnUse">
                            <path d="M48 0H0v48" stroke="currentColor" stroke-width="1" fill="none" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#maritime-grid)" />
                </svg>
            </div>

            <div class="relative flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-[#0369a1] to-[#06b6d4] shadow-lg shadow-cyan-950/40">
                    <x-icon name="anchor" class="h-6 w-6" />
                </span>
                <div>
                    <p class="text-base font-semibold tracking-tight">Shipyard CMMS</p>
                    <p class="text-[0.6875rem] font-semibold uppercase tracking-[0.18em] text-slate-400">Maritime maintenance operations</p>
                </div>
            </div>

            <div class="relative my-auto max-w-xl py-16">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-cyan-300">Fleet asset management</p>
                <h1 class="mt-4 text-4xl font-semibold leading-tight tracking-tight">
                    Planned maintenance, work orders and inventory in one operational view.
                </h1>
                <p class="mt-5 text-base leading-relaxed text-slate-300">
                    Computerized Maintenance Management System for vessel assets, planned maintenance,
                    work orders and spare-parts inventory.
                </p>

                <ul class="mt-9 grid gap-3 text-sm text-slate-300 sm:grid-cols-2">
                    <li class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10 text-cyan-300"><x-icon name="asset" class="h-3.5 w-3.5" /></span>
                        Vessel asset registry
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10 text-cyan-300"><x-icon name="plan" class="h-3.5 w-3.5" /></span>
                        Planned maintenance
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10 text-cyan-300"><x-icon name="work-orders" class="h-3.5 w-3.5" /></span>
                        Work-order lifecycle
                    </li>
                    <li class="flex items-center gap-2.5">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-white/10 text-cyan-300"><x-icon name="spares" class="h-3.5 w-3.5" /></span>
                        Spare-parts control
                    </li>
                </ul>
            </div>

            <div class="relative flex items-center justify-between border-t border-white/10 pt-5 text-xs text-slate-400">
                <p>MNA4003 · Artificial Intelligence in Naval Architecture Technology</p>
                <p class="font-semibold tracking-wide">S79244</p>
            </div>
        </section>

        <section class="flex min-h-screen flex-col bg-[var(--canvas)]">
            <div class="flex items-center justify-between px-5 py-5 sm:px-8">
                <div class="flex items-center gap-2.5 lg:invisible">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-[#0369a1] to-[#06b6d4] text-white">
                        <x-icon name="anchor" class="h-5 w-5" />
                    </span>
                    <span class="text-sm font-semibold tracking-tight text-[var(--ink)]">Shipyard CMMS</span>
                </div>

                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-[var(--border)] bg-[var(--surface)] text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Switch to dark theme"
                    title="Switch to dark theme"
                >
                    <x-icon name="sun" class="theme-icon-light h-5 w-5" />
                    <x-icon name="moon" class="theme-icon-dark h-5 w-5" />
                </button>
            </div>

            <main class="flex flex-1 items-center justify-center px-5 pb-10 sm:px-8">
                <div class="w-full max-w-md">
                    @yield('content')
                </div>
            </main>

            <footer class="px-5 pb-6 text-center text-xs text-[var(--ink-subtle)] sm:px-8">
                Authorised users only. Activity is recorded in the audit log.
            </footer>
        </section>
    </div>
</body>
</html>
