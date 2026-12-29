<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · Precy's Beauty Salon</title>
    <script>
        // Applied before first paint so the theme and sidebar do not flash
        if (localStorage.getItem('salon_theme') === 'dark') { document.documentElement.classList.add('dark'); }
        if (localStorage.getItem('salon_sidebar') === 'collapsed') { document.documentElement.classList.add('sidebar-collapsed'); }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="salon-body">
@php
    $currentUser = auth()->user();
    $menu = match ($currentUser->role) {
        'admin' => [
            ['admin.dashboard', 'Dashboard', 'bi-grid-1x2'],
            ['admin.services', 'Services', 'bi-scissors'],
            ['admin.staff', 'Staff', 'bi-people'],
            ['admin.schedules', 'Staff schedules', 'bi-calendar3'],
            ['admin.appointments', 'Appointments', 'bi-calendar2-week'],
            ['admin.gcash', 'GCash payment', 'bi-wallet2'],
            ['admin.sales', 'Sales', 'bi-graph-up-arrow'],
            ['admin.settings', 'Salon settings', 'bi-gear'],
        ],
        'staff' => [
            ['staff.dashboard', 'Dashboard', 'bi-grid-1x2'],
            ['staff.schedule', 'My schedule', 'bi-calendar3'],
            ['staff.appointments', 'My appointments', 'bi-calendar2-week'],
            ['staff.sales', 'My sales', 'bi-graph-up-arrow'],
        ],
        default => [
            ['customer.dashboard', 'Dashboard', 'bi-grid-1x2'],
            ['customer.services', 'Browse services', 'bi-scissors'],
            ['customer.booking', 'Book appointment', 'bi-calendar-plus'],
            ['customer.appointments', 'My appointments', 'bi-calendar2-week'],
        ],
    };
@endphp
<div class="app-shell">
    <div class="sidebar-backdrop" data-sidebar-close></div>
    <aside class="sidebar" id="salonSidebar">
        <a class="brand-lockup" href="{{ route('dashboard') }}">
            <span class="brand-mark"><i class="bi bi-flower1"></i></span>
            <span><span class="brand-name">Precy's</span><small>BEAUTY SALON</small></span>
        </a>
        <div class="sidebar-label">MENU</div>
        <nav class="sidebar-nav">
            @foreach ($menu as [$routeName, $label, $icon])
                <a class="sidebar-link {{ request()->routeIs($routeName) ? 'active' : '' }}" href="{{ route($routeName) }}">
                    <i class="bi {{ $icon }}"></i><span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="sidebar-bottom">
            <div class="profile-card">
                <div class="avatar">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</div>
                <div class="profile-copy"><strong>{{ $currentUser->name }}</strong><span>{{ ucfirst($currentUser->role) }}</span></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="icon-button logout-button" type="submit" aria-label="Log out" title="Log out"><i class="bi bi-box-arrow-right"></i></button>
                </form>
            </div>
        </div>
    </aside>
    <main class="main-panel">
        <header class="topbar">
            <button type="button" class="icon-button sidebar-toggle" data-sidebar-toggle aria-label="Open menu"><i class="bi bi-list"></i></button>
            <button type="button" class="icon-button sidebar-collapse" data-sidebar-collapse aria-controls="salonSidebar" aria-label="Collapse or expand the menu"><i class="bi bi-layout-sidebar-inset"></i></button>
            <div class="topbar-context"><span class="eyebrow">PRECY'S BEAUTY SALON</span><span class="topbar-divider">/</span><span>@yield('topbar', 'Workspace')</span></div>
            <div class="topbar-right">
    <button type="button" class="icon-button theme-toggle" id="themeToggle" aria-label="Toggle dark mode" title="Toggle dark mode">
        <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
    </button>
    @if ($currentUser->role === 'staff')
        @include('partials.staff-notifications')
    @endif
    <span class="today-label">{{ now()->format('l, F j') }}</span>
    <span class="topbar-avatar">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</span>
</div>
        </header>
        <div class="page-content">
            @yield('page-content')
        </div>
    </main>
</div>
@stack('modals')
<div class="toast-stack">
    @foreach (['success' => 'bi-check-circle-fill', 'error' => 'bi-exclamation-circle-fill'] as $type => $icon)
        @if (session($type))
            <div @class(['salon-toast', 'is-error' => $type === 'error']) role="{{ $type === 'error' ? 'alert' : 'status' }}">
                <i class="bi {{ $icon }}"></i><span>{{ session($type) }}</span>
                <button type="button" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button>
            </div>
        @endif
    @endforeach
</div>
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content salon-modal">
            <div class="confirm-body">
                <span class="confirm-icon"><i class="bi bi-exclamation-triangle"></i></span>
                <h2 id="confirmTitle">Are you sure?</h2>
                <p data-confirm-message></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-muted" data-bs-dismiss="modal">No, go back</button>
                <button type="button" class="btn btn-salon btn-danger-solid" data-confirm-accept>Yes, continue</button>
            </div>
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>