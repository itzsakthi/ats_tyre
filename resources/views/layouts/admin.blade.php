<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('page-title', 'Dashboard') — ATS Engineering &amp; Tyre Solutions</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#074799] text-slate-900 antialiased">
    @php
        $user = auth()->user();
        $navGroups = [
            'Main' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard', 'module' => 'dashboard', 'icon' => 'grid'],
                ['label' => 'Alerts', 'route' => 'alerts.index', 'pattern' => 'alerts.*', 'module' => 'alerts', 'icon' => 'bell', 'badge' => $headerAlertCount ?? 0],
            ],
            'Fleet' => [
                ['label' => 'TMC Master', 'route' => 'tmcs.index', 'pattern' => 'tmcs.*', 'module' => 'tmcs', 'icon' => 'tmc', 'admin_only' => true],
                ['label' => 'Fleet Master', 'route' => 'fleets.index', 'pattern' => 'fleets.*', 'module' => 'fleets', 'icon' => 'truck', 'admin_only' => true],
                ['label' => 'Vehicles', 'route' => 'vehicles.index', 'pattern' => 'vehicles.*', 'module' => 'vehicles', 'icon' => 'bus'],
                ['label' => 'Inspections', 'route' => 'inspections.index', 'pattern' => 'inspections.*', 'module' => 'inspections', 'icon' => 'clipboard'],
                ['label' => 'Tyre Master', 'route' => 'tyres.index', 'pattern' => 'tyres.*', 'module' => 'tyres', 'icon' => 'disc'],
            ],
            'Operations' => [
                ['label' => 'Maintenance', 'route' => 'maintenance.index', 'pattern' => 'maintenance.index', 'module' => 'maintenance', 'icon' => 'wrench'],
                ['label' => 'Maintenance history', 'route' => 'maintenance.history', 'pattern' => 'maintenance.history', 'module' => 'maintenance', 'icon' => 'history'],
                ['label' => 'Reports', 'route' => 'reports.index', 'pattern' => 'reports.*', 'module' => 'reports', 'icon' => 'chart'],
            ],
            'Admin' => [
                ['label' => 'User Management', 'route' => 'users.index', 'pattern' => 'users.*', 'module' => 'users', 'icon' => 'users'],
                ['label' => 'Roles & Permission', 'route' => 'roles.index', 'pattern' => 'roles.*', 'module' => 'roles', 'icon' => 'key'],
                ['label' => 'Settings', 'route' => 'settings.index', 'pattern' => 'settings.*', 'module' => 'settings', 'icon' => 'cog'],
            ],
        ];
    @endphp

    <!-- Mobile Sidebar Backdrop -->
    <div
        id="ats-sidebar-backdrop"
        class="apple-backdrop fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-xs hidden opacity-0 pointer-events-none lg:hidden"
    ></div>

    <!-- Fixed Left Sidebar -->
    <aside
        id="ats-sidebar"
        class="apple-drawer-panel fixed inset-y-0 left-0 z-50 w-60 bg-[#074799] text-white flex flex-col -translate-x-full lg:translate-x-0"
    >
        <!-- Brand Logo -->
        <div class="h-16 px-5 flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard') }}" class="apple-press inline-flex items-center bg-white rounded-xl px-3 py-1.5 shadow-sm">
                <x-ats-logo class="h-7 w-auto" />
            </a>
            <button
                type="button"
                id="ats-sidebar-close"
                class="apple-press lg:hidden rounded-lg p-1.5 text-white/80 hover:text-white hover:bg-white/10"
                aria-label="Close sidebar"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Grouped Navigation -->
        <nav class="flex-1 overflow-y-auto px-3.5 py-3 space-y-5">
            @foreach ($navGroups as $groupName => $items)
                @php
                    $visibleItems = collect($items)->filter(function ($item) use ($user) {
                        if (! empty($item['admin_only']) && ! $user->isAdmin()) {
                            return false;
                        }

                        return $user->hasPermission($item['module'], 'read');
                    });
                @endphp
                @if ($visibleItems->isNotEmpty())
                    <div>
                        <p class="px-3 mb-1.5 text-[11px] font-medium tracking-wide text-blue-200/70">{{ $groupName }}</p>
                        <ul class="space-y-1">
                            @foreach ($visibleItems as $item)
                                @php $active = request()->routeIs($item['pattern']); @endphp
                                <li>
                                    <a
                                        href="{{ route($item['route']) }}"
                                        class="apple-press flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl text-[13px] transition-colors {{ $active ? 'bg-white text-[#074799] font-semibold shadow-sm' : 'text-blue-100/90 hover:bg-white/10 hover:text-white font-medium' }}"
                                    >
                                        <span class="flex items-center gap-2.5 min-w-0">
                                            @include('layouts.partials.nav-icon', ['icon' => $item['icon'], 'active' => $active])
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </span>
                                        @if (isset($item['badge']))
                                            <span
                                                @if($item['module'] === 'alerts') id="ats-sidebar-alert-count" @endif
                                                class="tabular-nums text-[10px] font-bold px-1.5 py-0.5 rounded-full {{ $active ? 'bg-[#074799] text-white' : 'bg-rose-500 text-white' }} {{ $item['badge'] > 0 ? '' : 'hidden' }}"
                                            >
                                                {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach

                            @if ($groupName === 'Admin')
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="apple-press w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[13px] text-blue-100/90 hover:bg-white/10 hover:text-white font-medium cursor-pointer text-left"
                                        >
                                            @include('layouts.partials.nav-icon', ['icon' => 'logout', 'active' => false])
                                            <span>Logout</span>
                                        </button>
                                    </form>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif
            @endforeach

            @if (!$user->hasPermission('users', 'read'))
                <div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="apple-press w-full flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[13px] text-blue-100/90 hover:bg-white/10 hover:text-white font-medium cursor-pointer text-left"
                        >
                            @include('layouts.partials.nav-icon', ['icon' => 'logout', 'active' => false])
                            <span>Logout</span>
                        </button>
                    </form>
                </div>
            @endif
        </nav>
    </aside>

    <!-- Main Shell -->
    <div class="lg:pl-60 min-h-screen flex flex-col">
        <!-- Sticky Translucent Top Header Bar -->
        <header class="apple-glass-header sticky top-0 z-30 h-16 px-4 sm:px-6 flex items-center justify-between gap-3 text-white">
            <div class="flex items-center gap-3 min-w-0">
                <button
                    type="button"
                    id="ats-sidebar-open"
                    class="apple-press lg:hidden rounded-lg p-2 text-white/90 hover:bg-white/10 focus:outline-none"
                    aria-label="Open navigation menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-lg sm:text-xl font-bold tracking-tight truncate">@yield('page-title', 'Dashboard')</h1>
                @if ($user->fleet)
                    <span class="hidden md:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-white/15 text-blue-50">
                        {{ $user->fleet->name }} ({{ $user->fleet->branch_city }})
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2.5 sm:gap-4">
                <!-- Global AJAX Search Bar -->
                <div class="relative hidden sm:block w-56 md:w-72">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.35-4.35"/>
                        </svg>
                    </span>
                    <input
                        id="ats-global-search"
                        type="search"
                        data-search-url="{{ route('search') }}"
                        placeholder="Search here..."
                        autocomplete="off"
                        class="w-full rounded-xl bg-white pl-9 pr-3 py-2 text-xs sm:text-sm text-slate-800 placeholder-slate-400 shadow-xs focus:outline-none focus:ring-2 focus:ring-white/40"
                    >
                    <div
                        id="ats-search-results"
                        class="hidden absolute left-0 right-0 mt-2 bg-white rounded-xl shadow-xl border border-slate-100 overflow-hidden z-50 max-h-80 overflow-y-auto"
                    ></div>
                </div>

                <!-- Notification Bell Dropdown -->
                <div class="relative">
                    <button
                        id="ats-bell-btn"
                        type="button"
                        class="apple-press relative flex items-center justify-center w-9 h-9 rounded-xl bg-white/95 text-[#074799] shadow-xs hover:bg-white cursor-pointer"
                        aria-label="Active Alerts"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span
                            id="ats-header-alert-count"
                            class="tabular-nums absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-[#074799] {{ ($headerAlertCount ?? 0) > 0 ? '' : 'hidden' }}"
                        >
                            {{ $headerAlertCount ?? 0 }}
                        </span>
                    </button>

                    <div
                        id="ats-bell-dropdown"
                        class="hidden absolute right-0 mt-2 w-80 bg-white text-slate-800 rounded-2xl shadow-2xl border border-slate-100 overflow-hidden z-50"
                    >
                        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-900">Active Alerts (<span id="ats-header-dropdown-count">{{ $headerAlertCount ?? 0 }}</span>)</span>
                            <a href="{{ route('alerts.index') }}" class="text-xs font-medium text-[#074799] hover:underline">View All</a>
                        </div>
                        <div class="divide-y divide-slate-100 max-h-72 overflow-y-auto">
                            @forelse ($headerAlerts ?? [] as $alert)
                                <a href="{{ route('alerts.index') }}" class="block px-4 py-2.5 hover:bg-slate-50 transition-colors">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-semibold text-slate-800 truncate">{{ $alert->title }}</span>
                                        <x-status-badge :status="$alert->severity" />
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $alert->message }}</p>
                                </a>
                            @empty
                                <p class="px-4 py-6 text-center text-xs text-slate-400">No active alerts.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- User Profile Menu -->
                <div class="relative">
                    <button
                        id="ats-profile-btn"
                        type="button"
                        class="apple-press flex items-center gap-2.5 rounded-xl px-2 py-1 hover:bg-white/10 transition-colors cursor-pointer text-left"
                    >
                        <div class="w-9 h-9 rounded-full bg-white text-[#074799] font-bold text-sm flex items-center justify-center shadow-xs shrink-0">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <div class="hidden md:block leading-tight">
                            <p class="text-xs font-semibold text-white">{{ $user->name }}</p>
                            <p class="text-[11px] text-blue-100/80">{{ $user->role?->name ?? 'User' }}</p>
                        </div>
                        <svg class="hidden md:block w-3.5 h-3.5 text-blue-100/80" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div
                        id="ats-profile-dropdown"
                        class="hidden absolute right-0 mt-2 w-52 bg-white text-slate-800 rounded-xl shadow-xl border border-slate-100 overflow-hidden z-50"
                    >
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-xs font-semibold text-slate-900">{{ $user->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $user->email }}</p>
                        </div>
                        @if ($user->hasPermission('settings', 'read'))
                            <a href="{{ route('settings.index') }}" class="block px-4 py-2 text-xs text-slate-700 hover:bg-slate-50">Threshold Settings</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 cursor-pointer">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Crisp White/Off-White Rounded Content Canvas -->
        <main class="flex-1 bg-[#F8FAFC] rounded-tl-[28px] p-4 sm:p-6">
            @yield('content')
        </main>
    </div>

    @stack('drawers')
    @stack('scripts')
</body>
</html>
