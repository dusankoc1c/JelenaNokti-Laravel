<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin panel')</title>
    @vite('resources/css/admin-dashboard.css')
</head>
<body>
<div class="admin-layout">

    <aside class="sidebar">
        <div class="sidebar__logo">Salon - Admin</div>

        <ul class="sidebar__nav">
            <li>
                <a href="{{ route('admin.dashboard') }}"
                   class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    Kontrolna tabla
                </a>
            </li>
            <li>
                <a href="{{ route('admin.categories.index') }}"
                   class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">
                    Kategorije
                </a>
            </li>
            <li>
                <a href="#" class="{{ request()->routeIs('admin.reservations.*') ? 'active' : '' }}">
                    Rezervacije
                </a>
            </li>
            <li>
                <a href="{{ route('admin.services.index') }}"
                   class="{{ request()->routeIs('admin.services.*') ? 'active' : '' }}">
                    Usluge
                </a>
            </li>
            <li>
                <a href="{{ route('admin.calendar') }}" class="@if (request()->routeIs('admin.calendar*')) active @endif">
                    Kalendar
                </a>
            </li>
        </ul>

        <div class="sidebar__footer">
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Odjavi se</button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        @if (session('success'))
            <div class="alert alert--success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert--error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>
