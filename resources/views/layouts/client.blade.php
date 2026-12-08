<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- yieldContent vraca vec escapovan tekst (kao i @yield), zato ispod stoji {!! !!} --}}
    @php
        $pageTitle = $__env->yieldContent('title', 'Nails By Jeca');
        $pageDescription = $__env->yieldContent('description', 'Manikir, pedikir i dizajn noktiju. Pogledajte radove i usluge i zakažite termin online.');
    @endphp
    <title>{!! $pageTitle !!}</title>
    <meta name="description" content="{!! $pageDescription !!}">
    <meta name="theme-color" content="#578057">
    @include('partials.favicons')

    {{-- Pregled linka kad se sajt podeli (Instagram, WhatsApp, Viber, Facebook) --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Nails By Jeca">
    <meta property="og:locale" content="sr_RS">
    <meta property="og:title" content="{!! $pageTitle !!}">
    <meta property="og:description" content="{!! $pageDescription !!}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/og-image.jpg') }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Logo salona Nails By Jeca">
    <meta name="twitter:card" content="summary_large_image">

    <script>document.documentElement.classList.add('js');</script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..600;1,9..144,300..600&family=Jost:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/client.css', 'resources/js/landing.js'])
</head>
<body>
<a href="#sadrzaj" class="skip-link">Preskoči na sadržaj</a>

@yield('content')

@include('partials.cart-widget')
</body>
</html>
