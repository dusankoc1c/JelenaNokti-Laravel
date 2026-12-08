<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2e2a28">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Jeca admin">
    <title>@yield('title', 'Admin panel')</title>
    @include('partials.favicons')
    @vite('resources/css/admin-dashboard.css')
</head>
<body>
@php
    // Admin meni (isti za racunar i telefon)
    $adminNav = [
        ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Rezervacije', 'icon' => 'requests', 'badge' => true],
        ['route' => 'admin.calendar', 'active' => 'admin.calendar*', 'label' => 'Kalendar', 'icon' => 'calendar', 'badge' => false],
        ['route' => 'admin.services.index', 'active' => 'admin.services.*', 'label' => 'Usluge', 'icon' => 'services', 'badge' => false],
        ['route' => 'admin.categories.index', 'active' => 'admin.categories.*', 'label' => 'Kategorije', 'icon' => 'categories', 'badge' => false],
    ];

    $adminIcons = [
        'requests' => '<path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'services' => '<path d="M12 3l1.8 4.6L18.5 9l-4.7 1.4L12 15l-1.8-4.6L5.5 9l4.7-1.4z"/><path d="M18.5 15l.8 1.9 1.9.8-1.9.8-.8 1.9-.8-1.9-1.9-.8 1.9-.8z"/>',
        'categories' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    ];

    $pendingCount = $pendingCount ?? 0;
@endphp

<div class="admin-layout">

    {{-- Racunar: meni sa leve strane --}}
    <aside class="sidebar">
        <div class="sidebar__logo">Nails By Jeca <span class="sidebar__logo-tag">admin</span></div>

        <ul class="sidebar__nav">
            @foreach ($adminNav as $item)
                @php $isActive = request()->routeIs($item['active']); @endphp
                <li>
                    <a href="{{ route($item['route']) }}" class="{{ $isActive ? 'active' : '' }}"
                       @if ($isActive) aria-current="page" @endif>
                        <span>{{ $item['label'] }}</span>
                        @if ($item['badge'])
                            <span class="nav-badge" data-pending-badge @if ($pendingCount === 0) hidden @endif
                                  aria-label="{{ $pendingCount }} čeka potvrdu">{{ $pendingCount }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="sidebar__footer">
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn-logout">Odjavi se</button>
            </form>
        </div>
    </aside>

    {{-- Telefon: gornja traka --}}
    <header class="appbar">
        <span class="appbar__brand">Nails By <b>Jeca</b></span>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="appbar__logout">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $adminIcons['logout'] !!}</svg>
                Odjava
            </button>
        </form>
    </header>

    <main class="main-content">
        @if (session('success'))
            <div class="alert alert--success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert--error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    {{-- Telefon: donji meni, uvek pri ruci palcu --}}
    <nav class="tabbar" aria-label="Admin meni">
        @foreach ($adminNav as $item)
            @php $isActive = request()->routeIs($item['active']); @endphp
            <a href="{{ route($item['route']) }}" class="tabbar__item {{ $isActive ? 'is-active' : '' }}"
               @if ($isActive) aria-current="page" @endif>
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $adminIcons[$item['icon']] !!}</svg>
                <span>{{ $item['label'] }}</span>
                @if ($item['badge'])
                    <span class="tabbar__badge" data-pending-badge @if ($pendingCount === 0) hidden @endif
                          aria-label="{{ $pendingCount }} čeka potvrdu">{{ $pendingCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</div>
</body>
</html>
