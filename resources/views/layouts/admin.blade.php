<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2e2a28">
    <title>@yield('title', 'Admin panel')</title>
    @include('partials.favicons')
    @vite('resources/css/admin.css')
</head>
<body>
@yield('content')
</body>
</html>
