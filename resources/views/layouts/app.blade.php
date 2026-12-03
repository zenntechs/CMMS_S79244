<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — Shipyard CMMS</title>

    @include('partials.theme-bootstrap')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full font-sans antialiased">
    <a href="#main-content" class="skip-link">Skip to main content</a>

    @php
        $user = auth()->user();
        $initials = $user
            ? \Illuminate\Support\Str::of($user->name)->explode(' ')->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))->take(2)->implode('')
            : '';
    @endphp

    <div class="app-shell min-h-screen lg:flex" data-app-shell data-collapsed="false">
        <div
            class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-sm lg:hidden"
            data-sidebar-overlay
            hidden
        ></div>

        <aside
            id="application-sidebar"
            class="app-sidebar flex h-screen flex-col lg:sticky lg:top-0 lg:h-screen lg:flex-none"
            data-sidebar
            aria-label="Application sidebar"
        >
            <div class="sidebar-brand">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" aria-label="Shipyard CMMS dashboard">
                    <span class="sidebar-brand-mark">
                        <x-icon name="anchor" class="h-5 w-5" />
                    </span>
                    <span class="sidebar-brand-text min-w-0">
                        <span class="block truncate text-sm font-semibold tracking-tight text-white">Shipyard CMMS</span>
                        <span class="block truncate text-[0.625rem] font-semibold uppercase tracking-[0.08em] text-slate-400">Vessel maintenance</span>
                    </span>
                </a>

                <button
                    type="button"
                    class="ml-auto inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-white/10 hover:text-white lg:hidden"
                    data-sidebar-close
                    aria-label="Close navigation"
                >
                    <x-icon name="close" />
                </button>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Primary">
                <div class="space-y-1">
                    <p class="sidebar-group-label">Overview</p>
                    <x-ui.nav-link :href="route('dashboard')" icon="dashboard" :active="request()->routeIs('dashboard')">Dashboard</x-ui.nav-link>
                    <x-ui.nav-link :href="route('vessel.show')" icon="vessel" :active="request()->routeIs('vessel.*')">Vessel</x-ui.nav-link>
                </div>

                <div class="space-y-1">
                    <p class="sidebar-group-label">Maintenance</p>
                    <x-ui.nav-link :href="route('assets.index')" icon="asset" :active="request()->routeIs('assets.*')">Assets</x-ui.nav-link>
                    <x-ui.nav-link :href="route('plans.index')" icon="plan" :active="request()->routeIs('plans.*')">Maintenance plans</x-ui.nav-link>
                    <x-ui.nav-link :href="route('work-orders.index')" icon="work-orders" :active="request()->routeIs('work-orders.*')">Work orders</x-ui.nav-link>
                </div>

                <div class="space-y-1">
                    <p class="sidebar-group-label">Inventory</p>
                    <x-ui.nav-link :href="route('spares.index')" icon="spares" :active="request()->routeIs('spares.*')">Spare parts</x-ui.nav-link>
                </div>

                <div class="space-y-1">
                    <p class="sidebar-group-label">Monitoring</p>
                    <x-ui.nav-link :href="route('reports.index')" icon="reports" :active="request()->routeIs('reports.*')">Reports</x-ui.nav-link>
                    @can('viewAny', App\Models\AuditEvent::class)
                        <x-ui.nav-link :href="route('audit.index')" icon="audit" :active="request()->routeIs('audit.*')">Audit logs</x-ui.nav-link>
                    @endcan
                </div>

                @if ($user?->isChiefEngineer())
                    <div class="space-y-1">
                        <p class="sidebar-group-label">Administration</p>
                        <x-ui.nav-link :href="route('admin.users.index')" icon="users" :active="request()->routeIs('admin.users.*')">User accounts</x-ui.nav-link>
                    </div>
                @endif
            </nav>

            <div class="sidebar-footer">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-white/10 text-xs font-semibold text-white">
                        {{ $initials }}
                    </span>
                    <div class="sidebar-footer-text min-w-0">
                        <p class="truncate text-sm font-medium text-white">{{ $user?->name }}</p>
                        <p class="truncate text-xs text-slate-400">{{ $user?->role->label() }}</p>
                    </div>
                </div>
                <p class="sidebar-footer-text mt-3 text-[0.6875rem] font-medium uppercase tracking-[0.14em] text-slate-500">MNA4003 · S79244</p>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="app-topbar sticky top-0 z-30">
                <div class="flex h-16 items-center gap-2 px-4 sm:px-6 lg:px-8">
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)] lg:hidden"
                        data-sidebar-open
                        aria-controls="application-sidebar"
                        aria-expanded="false"
                        aria-label="Open navigation"
                    >
                        <x-icon name="menu" />
                    </button>

                    <button
                        type="button"
                        class="hidden h-9 w-9 items-center justify-center rounded-lg text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)] lg:inline-flex"
                        data-sidebar-collapse
                        aria-controls="application-sidebar"
                        aria-expanded="true"
                        aria-label="Collapse sidebar"
                    >
                        <x-icon name="panel-left" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <nav aria-label="Breadcrumb" class="hidden sm:block">
                            <ol class="flex items-center gap-1.5 text-xs font-medium text-[var(--ink-subtle)]">
                                <li><a href="{{ route('dashboard') }}" class="hover:text-[var(--ink)]">Shipyard CMMS</a></li>
                                <li aria-hidden="true"><x-icon name="chevron-right" class="h-3.5 w-3.5" /></li>
                                <li class="truncate text-[var(--ink-muted)]" aria-current="page">@yield('title', 'Dashboard')</li>
                            </ol>
                        </nav>
                        <p class="truncate text-sm font-semibold text-[var(--ink)] sm:hidden">@yield('title', 'Dashboard')</p>
                    </div>

                    <div class="flex items-center gap-2">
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

                        <div class="hidden items-center gap-3 border-l border-[var(--border)] pl-3 sm:flex">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[var(--primary-soft)] text-xs font-semibold text-[var(--primary)]">
                                {{ $initials }}
                            </span>
                            <div class="min-w-0 leading-tight">
                                <p class="truncate text-sm font-semibold text-[var(--ink)]">{{ $user?->name }}</p>
                                <p class="truncate text-xs text-[var(--ink-subtle)]">{{ $user?->role->label() }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex h-9 items-center justify-center gap-2 rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 text-sm font-medium text-[var(--ink-muted)] hover:bg-[var(--surface-muted)] hover:text-[var(--ink)]"
                                title="Sign out"
                            >
                                <x-icon name="logout" class="h-4 w-4" />
                                <span class="hidden md:inline">Sign out</span>
                                <span class="sr-only md:hidden">Sign out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            <main id="main-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8" tabindex="-1">
                @if (session('status'))
                    <div class="mb-5">
                        <x-ui.alert tone="success">{{ session('status') }}</x-ui.alert>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="border-t border-[var(--border)] px-4 py-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--ink-subtle)]">
                    <p>Shipyard CMMS — Computerized Maintenance Management System</p>
                    <p>MNA4003 · Student ID S79244</p>
                </div>
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
