<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Nails By Jeca')</title>
    <meta name="description" content="@yield('description', 'Manikir, pedikir i dizajn noktiju. Pogledajte radove i usluge i zakažite termin online.')">
    <meta name="theme-color" content="#578057">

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
