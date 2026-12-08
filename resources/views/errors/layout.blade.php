{{--
    Zajednicki izgled stranica greske (404, 500...).
    Namerno ne koristi Vite, sesiju ni bazu: mora da radi i kada je ostatak sajta u kvaru.
--}}
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#578057">
    <title>@yield('title') - Nails By Jeca</title>
    @include('partials.favicons')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400..600&family=Jost:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --green: #578057;
            --green-deep: #2f4a33;
            --sage: #a0b087;
            --sage-soft: #dfe7d2;
            --paper: #f5f8f1;
            --ink: #1c2b20;
            --ink-soft: #4b5d4f;
            --font-display: 'Fraunces', Georgia, 'Times New Roman', serif;
            --font-body: 'Jost', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            background-color: var(--paper);
            color: var(--ink);
            font-family: var(--font-body);
            font-size: 1rem;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .err-head {
            padding: 20px clamp(18px, 5vw, 56px);
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--green-deep);
            text-decoration: none;
            white-space: nowrap;
        }

        .brand__nails {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: 1.3rem;
            letter-spacing: -0.01em;
        }

        .brand__tag {
            padding: 3px 14px 4px;
            background: linear-gradient(105deg, var(--green-deep) 0%, var(--green) 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 1.3rem;
            line-height: 1.3;
            clip-path: polygon(6px 0, 100% 0, calc(100% - 6px) 100%, 0 100%);
        }

        .err {
            position: relative;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px clamp(18px, 5vw, 56px) clamp(80px, 12vw, 140px);
            overflow: hidden;
        }

        /* Kosa zelena povrsina u dnu, kao na ostatku sajta */
        .err::before {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 38%;
            background: linear-gradient(105deg, var(--sage-soft) 0%, #c9d9b8 100%);
            clip-path: polygon(0 clamp(24px, 5vw, 64px), 100% 0, 100% 100%, 0 100%);
        }

        .err__card {
            position: relative;
            width: 100%;
            max-width: 560px;
            padding: clamp(28px, 6vw, 48px);
            background-color: #ffffff;
            box-shadow: 0 30px 60px -40px rgba(31, 53, 36, 0.45);
            text-align: center;
        }

        .err__card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(105deg, var(--green-deep) 0%, var(--green) 100%);
        }

        .err__code {
            margin-bottom: 6px;
            color: var(--sage);
            font-family: var(--font-display);
            font-size: clamp(3.4rem, 14vw, 5.5rem);
            font-weight: 400;
            line-height: 1;
            letter-spacing: -0.02em;
        }

        .err__title {
            margin-bottom: 12px;
            color: var(--green-deep);
            font-family: var(--font-display);
            font-size: clamp(1.5rem, 5vw, 2rem);
            font-weight: 500;
            line-height: 1.2;
        }

        .err__text {
            margin: 0 auto 28px;
            max-width: 42ch;
            color: var(--ink-soft);
        }

        .err__actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 12px 26px;
            border-radius: 2px;
            font-family: var(--font-body);
            font-size: 1rem;
            font-weight: 500;
            letter-spacing: 0.02em;
            text-decoration: none;
            transition: background-color 200ms ease, color 200ms ease;
        }

        .btn--solid {
            background-color: var(--green-deep);
            color: #ffffff;
        }

        .btn--solid:hover {
            background-color: var(--green);
        }

        .btn--outline {
            color: var(--green-deep);
            box-shadow: inset 0 0 0 1.5px var(--green-deep);
        }

        .btn--outline:hover {
            background-color: var(--paper);
        }

        .btn:focus-visible,
        .brand:focus-visible {
            outline: 2px solid var(--green);
            outline-offset: 3px;
        }

        @media (max-width: 420px) {
            .err__actions .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <header class="err-head">
        <a href="{{ url('/') }}" class="brand" aria-label="Nails By Jeca, početna stranica">
            <span class="brand__nails">Nails By</span>
            <span class="brand__tag">Jeca</span>
        </a>
    </header>

    <main class="err">
        <div class="err__card">
            <p class="err__code" aria-hidden="true">@yield('code')</p>
            <h1 class="err__title">@yield('heading')</h1>
            <p class="err__text">@yield('text')</p>

            <div class="err__actions">
                @section('actions')
                    <a href="{{ url('/') }}" class="btn btn--solid">Na početnu stranicu</a>
                    <a href="{{ url('/') }}/#usluge" class="btn btn--outline">Pogledaj usluge</a>
                @show
            </div>
        </div>
    </main>
</body>
</html>
