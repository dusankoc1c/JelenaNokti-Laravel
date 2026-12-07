@extends('layouts.client')

@section('title', 'Politika privatnosti - ' . $salon['name'])

@section('content')

    @include('partials.site-header')

    <main class="cart-page" id="sadrzaj">
        <div class="container">
            <article class="legal">
                <h1 class="section-title">Politika privatnosti</h1>
                <p class="legal__lead">
                    Kratko i jasno: vaše podatke koristimo samo da bismo zakazali i potvrdili vaš termin.
                </p>

                <h2>Ko obrađuje podatke</h2>
                <p>
                    Salon {{ $salon['name'] }}. Za sva pitanja o vašim podacima javite nam se
                    na {{ $salon['phone'] }} ili na Instagramu {{ $salon['instagram'] }}.
                </p>

                <h2>Koje podatke prikupljamo</h2>
                <p>
                    Kada pošaljete zahtev za termin: ime, kontakt (broj telefona ili Instagram profil),
                    e-mail adresu, napomenu ako je napišete, izabrane usluge i željeni termin.
                </p>

                <h2>Zašto</h2>
                <p>
                    Samo da bismo potvrdili, promenili ili otkazali vaš termin i javili vam se u vezi s njim.
                    Ne šaljemo reklame, ne prodajemo i ne ustupamo vaše podatke drugima.
                    Podatke obrađujemo na osnovu saglasnosti koju dajete pri slanju zahteva.
                </p>

                <h2>Ko još ima pristup</h2>
                <p>
                    Podatke vidi samo salon. Tehnički ih prenose i čuvaju firme koje nam pružaju
                    hosting sajta i slanje e-mail poruka.
                    Sajt učitava fontove sa servisa Google Fonts.
                    @if ($turnstileEnabled)
                        Pri slanju zahteva koristi Cloudflare Turnstile zaštitu od automatskih (lažnih) zahteva.
                    @endif
                    Ti servisi pri tome vide vašu IP adresu.
                </p>

                <h2>Koliko dugo</h2>
                <p>
                    Podatke o terminu čuvamo najduže 12 meseci od termina, a zatim ih brišemo.
                </p>

                <h2>Kolačići</h2>
                <p>
                    Koristimo samo kolačiće neophodne za rad sajta (korpa i zaštita formulara).
                    Ne koristimo kolačiće za praćenje ni reklame.
                </p>

                <h2>Vaša prava</h2>
                <p>
                    Možete tražiti uvid u svoje podatke, njihovu ispravku ili brisanje, i u svakom trenutku
                    povući saglasnost (to ne utiče na ono što je urađeno pre povlačenja).
                    Ako mislite da su vaši podaci obrađeni nezakonito, možete se obratiti Povereniku za
                    informacije od javnog značaja i zaštitu podataka o ličnosti
                    (<a href="https://www.poverenik.rs" target="_blank" rel="noopener">poverenik.rs</a>).
                </p>

                <p class="legal__updated">Poslednja izmena: decembar 2026.</p>
            </article>
        </div>
    </main>

    @include('partials.site-footer')

@endsection
