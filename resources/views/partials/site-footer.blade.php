<footer class="site-footer">
    <span class="site-footer__mark" aria-hidden="true">Jeca</span>

    <div class="container site-footer__top">
        <div>
            <a href="{{ route('landing') }}" class="site-footer__logo" aria-label="Nails By Jeca, početna stranica">
                Nails By <b>Jeca</b>
            </a>
            <p class="site-footer__tagline">Manikir, pedikir i dizajn na noktima.</p>
        </div>

        <nav class="site-footer__nav" aria-label="Podnožje">
            <a href="{{ route('landing') }}#radovi">Radovi</a>
            <a href="{{ route('landing') }}#usluge">Usluge</a>
            <a href="{{ route('landing') }}#instagram">Instagram</a>
        </nav>

        <a href="{{ route('landing') }}#usluge" class="btn btn--light">Rezerviši termin</a>
    </div>

    <div class="site-footer__bottom">
        <span>&copy; {{ date('Y') }} Nails By Jeca</span>
        <a href="{{ route('privacy') }}" class="site-footer__legal">Politika privatnosti</a>
        <a href="#" class="site-footer__up">
            Na vrh
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M6 15l6-6 6 6"/>
            </svg>
        </a>
    </div>
</footer>
