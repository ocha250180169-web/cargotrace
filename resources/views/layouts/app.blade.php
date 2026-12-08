<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') • CargoTrace</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/cargotrace.css') }}">
    @stack('styles')
</head>
<body class="workspace-page">
@php($currentUser = auth()->user())
@php($unreadNotifications = $currentUser->unreadNotifications()->count())
<div class="app-shell">
    <aside class="sidebar" id="workspace-sidebar">
        <a class="brand" href="{{ route('dashboard') }}" aria-label="CargoTrace dashboard">
            <span class="brand-mark" aria-hidden="true">C</span>
            <span>CargoTrace<small>GLOBAL LOGISTICS</small></span>
        </a>
        <div class="user-mini">
            <div class="avatar">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</div>
            <div><b>{{ $currentUser->name }}</b><small>{{ ucfirst($currentUser->role) }}</small></div>
        </div>
        <nav class="sidebar-nav" aria-label="Workspace navigation">
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" title="Dashboard">
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="11" width="7" height="10" rx="1.5"/><rect x="3" y="14" width="8" height="7" rx="1.5"/></svg><span class="nav-label">Dashboard</span>
            </a>
            <a class="{{ request()->routeIs('shipments.*') ? 'active' : '' }}" href="{{ route('shipments.index') }}" title="Shipments">
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h12v10H3zM15 10h4l2 3v4h-6zM7 17a2 2 0 1 0 4 0m7 0a2 2 0 1 0 4 0"/></svg><span class="nav-label">Shipments</span>
            </a>
            <a class="{{ request()->routeIs('tracking.*') ? 'active' : '' }}" href="{{ route('tracking.index') }}" title="Tracking">
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/><path d="M12 2v3m10 7h-3M12 22v-3M2 12h3"/></svg><span class="nav-label">Tracking</span>
            </a>
            <a class="{{ request()->routeIs('exceptions.*') ? 'active' : '' }}" href="{{ route('exceptions.index') }}" title="Exceptions">
                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21V4m0 1h12l-2 4 2 4H5"/><path d="M9 8v2m0 2h.01"/></svg><span class="nav-label">Exceptions</span>
            </a>
            @if($currentUser->role === 'admin')
                <a class="{{ request()->routeIs('admin.users*') ? 'active' : '' }}" href="{{ route('admin.users') }}" title="Users">
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3 20v-1a6 6 0 0 1 12 0v1m2-11a3 3 0 0 1 0 6m1 2a5 5 0 0 1 3 4"/></svg><span class="nav-label">Users</span>
                </a>
                <a class="{{ request()->routeIs('admin.carriers') ? 'active' : '' }}" href="{{ route('admin.carriers') }}" title="Carriers">
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7h12v10H3zM15 10h4l2 3v4h-6zM7 17a2 2 0 1 0 4 0m7 0a2 2 0 1 0 4 0"/></svg><span class="nav-label">Carriers</span>
                </a>
                <a class="{{ request()->routeIs('admin.locations') ? 'active' : '' }}" href="{{ route('admin.locations') }}" title="Locations">
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg><span class="nav-label">Locations</span>
                </a>
                <a class="{{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}" title="Reports">
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V10m8 10V4m8 16v-7"/><path d="M2 20h20"/></svg><span class="nav-label">Reports</span>
                </a>
                <a class="{{ request()->routeIs('admin.configuration') ? 'active' : '' }}" href="{{ route('admin.configuration') }}" title="Settings">
                    <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.9l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z"/></svg><span class="nav-label">Settings</span>
                </a>
            @endif
        </nav>
        <div class="sidebar-bottom">
            <div class="side-note">Shipment visibility, made simple.</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="nav-logout" type="submit" title="Logout"><svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5m5 5H3"/><path d="M12 3h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg><span class="nav-label">Logout</span></button>
            </form>
        </div>
    </aside>
    <button class="sidebar-scrim" type="button" data-sidebar-close aria-label="Close navigation"></button>
    <main class="main-area">
        <header class="topbar">
            <button class="sidebar-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="workspace-sidebar" data-sidebar-toggle>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <form class="workspace-search" method="GET" action="{{ route('shipments.index') }}" role="search">
                <label class="sr-only" for="workspace-search">Search shipments</label>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
                <input id="workspace-search" type="search" name="q" value="{{ request('q') }}" placeholder="Search shipments...">
            </form>
            <div class="topbar-actions">
                <a class="notification-link" href="{{ route('notifications.index') }}" aria-label="Notifications, {{ $unreadNotifications }} unread">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/></svg>
                    @if($unreadNotifications)
                        <span class="notification-count">{{ $unreadNotifications }}</span>
                    @endif
                </a>
                <div class="top-user">
                    <span class="avatar">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</span>
                    <span class="top-user-name">{{ $currentUser->name }}</span>
                </div>
            </div>
        </header>
        <div class="main-content">
            <div class="page-heading"><span class="eyebrow">CARGOTRACE WORKSPACE</span><h1>@yield('heading', 'Dashboard')</h1></div>
            @if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert error">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="alert error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
            @yield('content')
            <footer class="workspace-footer">© {{ date('Y') }} CargoTrace · Shipment visibility platform</footer>
        </div>
    </main>
</div>
@stack('scripts')
<script>
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
const sidebarClose = document.querySelector('[data-sidebar-close]');

function setSidebarOpen(open) {
    document.body.classList.toggle('sidebar-open', open);
    sidebarToggle.setAttribute('aria-expanded', String(open));
    sidebarToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
}

sidebarToggle.addEventListener('click', () => setSidebarOpen(!document.body.classList.contains('sidebar-open')));
sidebarClose.addEventListener('click', () => setSidebarOpen(false));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') setSidebarOpen(false);
});
</script>
</body>
</html>
